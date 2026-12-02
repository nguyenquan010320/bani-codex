<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\InquiryEvent;
use App\Models\User;
use App\Services\InquiryNotification;
use App\Support\Screen;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffInquiryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Inquiry::class);

        $actor = $request->user();
        $scopes = $actor->hasRole('admin') ? ['all' => 'Tất cả', 'unassigned' => 'Chưa giao']
            : ['unassigned' => 'Chưa giao', 'mine' => 'Của tôi'];
        $statuses = ['all' => 'Tất cả trạng thái'] + Inquiry::STATUSES;
        $status = $request->query('status', 'new');
        $scope = $request->query('scope', array_key_first($scopes));
        $keyword = $request->query('q', '');
        $notification = $request->query('notification', '');
        abort_unless(is_string($status) && isset($statuses[$status]) && is_string($scope) && isset($scopes[$scope])
            && (is_string($keyword) || $keyword === null) && mb_strlen($keyword ?? '') <= 254
            && in_array($notification, ['', null, 'failed'], true), 404);
        $keyword = trim($keyword ?? '');
        $notification ??= '';
        $filterQuery = array_filter(['status' => $status, 'scope' => $scope, 'q' => $keyword, 'notification' => $notification], fn (string $value) => $value !== '');

        $visible = Inquiry::visibleTo($actor);
        $hasInquiries = (clone $visible)->exists();
        $visible->when($scope === 'unassigned', fn ($query) => $query->whereNull('assignee_id'))
            ->when($scope === 'mine', fn ($query) => $query->where('assignee_id', $actor->id))
            ->when($keyword !== '', fn ($query) => $query->matchingKeyword($keyword))
            ->when($notification === 'failed', fn ($query) => $query->where('notification_status', 'failed'));
        $statusCounts = (clone $visible)->select('status')->selectRaw('count(*) as total')
            ->groupBy('status')->pluck('total', 'status');
        $statusCounts['all'] = $statusCounts->sum();
        $inquiries = $visible->with('assignee:id,name')->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(20)->appends($filterQuery)
            ->through(fn (Inquiry $inquiry): array => [
                'detailUrl' => route('staff.inquiries.show', $inquiry),
                'code' => $inquiry->code(),
                'createdAtLabel' => $this->localTime($inquiry->created_at),
                'typeLabel' => $inquiry->type === 'quote' ? 'Báo giá' : 'Tư vấn chung',
                'productName' => $inquiry->product_name_snapshot,
                'variantLabel' => $inquiry->variant_label_snapshot,
                'status' => $inquiry->status,
                'statusLabel' => Inquiry::STATUSES[$inquiry->status],
                'assigneeName' => $inquiry->assignee?->name,
                'notificationStatus' => $inquiry->notification_status,
                'notificationLabel' => Inquiry::NOTIFICATION_STATUSES[$inquiry->notification_status],
            ]);

        return Screen::render('staff.inquiries.index', [
            'inquiries' => $inquiries,
            'hasInquiries' => $hasInquiries,
            'hasAnyInquiries' => $hasInquiries,
            'hasActiveFilters' => $keyword !== '' || $notification !== '' || $status !== 'new' || $scope !== array_key_first($scopes),
            'filterQuery' => $filterQuery,
            'resetFilterUrl' => route('staff.inquiries.index'),
            'statusCounts' => $statusCounts,
            'filters' => [
                'status' => $status,
                'scope' => $scope,
                'availableScopes' => collect($scopes)->map(fn (string $label, string $value) => compact('label', 'value'))->values()->all(),
            ],
            'flashSuccess' => session('status'),
            'flashNotice' => session('notice'),
            'statuses' => $statuses,
            'scopes' => $scopes,
        ]);
    }

    public function show(Inquiry $inquiry): View
    {
        Gate::authorize('view', $inquiry);

        $inquiry->load(['assignee:id,name', 'events' => fn ($query) => $query
            ->with(['actor:id,name', 'previousAssignee:id,name', 'nextAssignee:id,name'])
            ->orderBy('created_at')->orderBy('id')]);

        $actions = [];
        foreach (['claim', 'assign', 'note', 'complete', 'reopen', 'retryNotification'] as $action) {
            if (Gate::allows($action, $inquiry) && ($action !== 'retryNotification' || $inquiry->canRetryNotification())) {
                $key = $action === 'retryNotification' ? 'resendNotification' : $action;
                $actions[$key] = route('staff.inquiries.'.$action, $inquiry);
            }
        }

        return Screen::render('staff.inquiries.show', [
            'inquiry' => [
                'id' => $inquiry->id,
                'code' => $inquiry->code(),
                'type' => $inquiry->type,
                'typeLabel' => $inquiry->type === 'quote' ? 'Báo giá sản phẩm' : 'Tư vấn chung',
                'status' => $inquiry->status,
                'statusLabel' => Inquiry::STATUSES[$inquiry->status],
                'createdAtLabel' => $this->localTime($inquiry->created_at),
                'contact' => $inquiry->only(['name', 'phone', 'email', 'message']),
                'snapshot' => $inquiry->type === 'quote' ? [
                    'productName' => $inquiry->product_name_snapshot,
                    'variantLabel' => $inquiry->variant_label_snapshot,
                    'specs' => $inquiry->variant_specs_snapshot ?? [],
                    'unit' => $inquiry->unit_snapshot,
                ] : null,
                'assignee' => $inquiry->assignee?->only(['id', 'name']),
                'notification' => [
                    'status' => $inquiry->notification_status,
                    'label' => Inquiry::NOTIFICATION_STATUSES[$inquiry->notification_status],
                    'sentAtLabel' => $inquiry->notification_sent_at ? $this->localTime($inquiry->notification_sent_at) : null,
                    'attempts' => $inquiry->notification_attempts,
                    'lastError' => $inquiry->notification_last_error,
                ],
            ],
            'events' => $inquiry->events->map(fn (InquiryEvent $event) => $this->eventData($event))->all(),
            'backUrl' => route('staff.inquiries.index'),
            'flashSuccess' => session('status'),
            'conflictNotice' => session('notice'),
            'actionError' => session('errors')?->first('assignee_id') ?: session('errors')?->first('expected_status'),
            'noteError' => session('errors')?->first('note'),
            'oldNote' => is_string(old('note')) ? old('note') : '',
            'allowedActions' => $actions,
            'eligibleAssignees' => isset($actions['assign']) || isset($actions['reopen'])
                ? User::query()->where('role', 'sales')->where('is_active', true)
                    ->orderBy('name')->orderBy('id')->get(['id', 'name'])->toArray()
                : [],
        ]);
    }

    public function change(Request $request, Inquiry $inquiry, string $inquiryAction): RedirectResponse
    {
        Gate::authorize('viewAny', Inquiry::class);
        $action = $inquiryAction;
        $actor = $request->user();
        abort_if(in_array($action, ['assign', 'reopen'], true) && ! $actor->hasRole('admin'), 403);
        abort_if($action === 'claim' && ! $actor->hasRole('sales'), 403);

        $rules = [
            'expected_status' => ['required', Rule::in(array_keys(Inquiry::STATUSES))],
            'expected_assignee_id' => ['present', 'nullable', 'integer', 'min:1'],
        ];
        if (in_array($action, ['assign', 'reopen'], true)) {
            $rules['assignee_id'] = ['required', 'integer', 'min:1'];
        }

        $fields = $request->validate($rules);
        $updated = DB::transaction(function () use ($inquiry, $actor, $action, $fields): Inquiry {
            $current = Inquiry::query()->lockForUpdate()->findOrFail($inquiry->id);
            $expectedAssignee = isset($fields['expected_assignee_id']) ? (int) $fields['expected_assignee_id'] : null;
            if ($current->status !== $fields['expected_status'] || $current->assignee_id !== $expectedAssignee) {
                return $current;
            }

            Gate::forUser($actor)->authorize($action, $current);
            $assignee = match ($action) {
                'claim' => $actor->id,
                'assign', 'reopen' => $this->activeAssignee((int) $fields['assignee_id']),
                'complete' => $current->assignee_id,
            };
            $status = $action === 'complete' ? 'completed' : 'in_progress';
            if ($current->assignee_id === $assignee && $current->status === $status) {
                return $current;
            }

            $current->events()->create([
                'actor_id' => $actor->id,
                'kind' => $current->assignee_id !== $assignee ? 'assignment' : 'status',
                'from_assignee_id' => $current->assignee_id,
                'to_assignee_id' => $assignee,
                'from_status' => $current->status,
                'to_status' => $status,
            ]);
            $current->forceFill(['assignee_id' => $assignee, 'status' => $status])->save();

            return $current;
        }, 3);

        if (! $updated->wasChanged(['status', 'assignee_id'])) {
            return $this->backToInquiry($updated, $actor)->with('notice', 'Yêu cầu đã thay đổi hoặc đã có người phụ trách. Vui lòng kiểm tra lại.');
        }

        return $this->backToInquiry($updated, $actor)->with('status', 'Đã cập nhật yêu cầu.');
    }

    public function note(Request $request, Inquiry $inquiry): RedirectResponse
    {
        Gate::authorize('note', $inquiry);
        $validated = $request->validate(['note' => ['required', 'string', 'max:4000']]);
        $actor = $request->user();

        $current = DB::transaction(function () use ($inquiry, $actor, $validated): Inquiry {
            $current = Inquiry::query()->lockForUpdate()->findOrFail($inquiry->id);
            if (Gate::forUser($actor)->allows('note', $current)) {
                $current->events()->create(['actor_id' => $actor->id, 'kind' => 'note', 'note' => $validated['note']]);
                $current->touch();
            }

            return $current;
        }, 3);

        $canNote = Gate::forUser($actor)->allows('note', $current);

        return $this->backToInquiry($current, $actor)->with(
            $canNote ? 'status' : 'notice',
            $canNote ? 'Đã lưu ghi chú.' : 'Yêu cầu đã thay đổi. Vui lòng kiểm tra lại.'
        );
    }

    public function retry(Request $request, Inquiry $inquiry, InquiryNotification $notification): RedirectResponse
    {
        $status = $notification->send($inquiry->id, $request->user());

        return $this->backToInquiry($inquiry->refresh(), $request->user())
            ->with('status', 'Thông báo email: '.Inquiry::NOTIFICATION_STATUSES[$status].'.');
    }

    private function eventData(InquiryEvent $event): array
    {
        $assignees = $event->kind === 'assignment'
            ? ($event->previousAssignee?->name ?? 'Chưa giao').' → '.($event->nextAssignee?->name ?? '—')
            : null;
        $statuses = $event->from_status !== $event->to_status
            ? Inquiry::STATUSES[$event->from_status].' → '.Inquiry::STATUSES[$event->to_status]
            : null;

        return [
            'createdAtLabel' => $this->localTime($event->created_at),
            'actorName' => $event->actor?->name,
            'kind' => $event->kind,
            'label' => match ($event->kind) {
                'assignment' => 'Phân công',
                'status' => 'Đổi trạng thái',
                default => 'Ghi chú',
            },
            'note' => $event->note,
            'detail' => implode(' · ', array_filter([$assignees, $statuses])),
        ];
    }

    private function activeAssignee(int $id): int
    {
        $assignee = User::query()->lockForUpdate()->find($id);
        if (! $assignee?->hasRole('sales')) {
            throw ValidationException::withMessages(['assignee_id' => 'Chọn nhân viên kinh doanh đang hoạt động.']);
        }

        return $assignee->id;
    }

    private function backToInquiry(Inquiry $inquiry, User $actor): RedirectResponse
    {
        return Gate::forUser($actor)->allows('view', $inquiry)
            ? redirect()->route('staff.inquiries.show', $inquiry, 303)
            : redirect()->route('staff.inquiries.index', status: 303);
    }

    private function localTime(CarbonInterface $time): string
    {
        return $time->copy()->tz(config('bani.display_timezone'))->format('d/m/Y H:i');
    }
}
