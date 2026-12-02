@foreach($fields as $name => $field)
    @include('admin.settings-field', [
        'field' => $name, 'label' => $field['label'], 'value' => $field['value'],
        'max' => $field['max'], 'type' => $field['max'] > 120 ? 'textarea' : 'text',
        'clearedFields' => [],
    ])
@endforeach
