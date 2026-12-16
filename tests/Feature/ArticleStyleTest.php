<?php

namespace Tests\Feature;

use App\Support\CataloguePresenter;
use App\Support\WebsitePresenter;
use Tests\TestCase;

class ArticleStyleTest extends TestCase
{
    public function test_article_formatting_survives_repeated_sanitization(): void
    {
        $html = '<h1>Một</h1><h2>Hai</h2><h3>Ba</h3><h4>Bốn</h4><h5>Năm</h5><h6>Sáu</h6>'
            .'<p>Dòng đầu<br>Dòng sau</p><p></p><p><span style="font-family: &quot;Times New Roman&quot;; font-size: 14pt; color: rgb(11, 51, 38);">'
            .'<strong><em><u>Giới thiệu</u></em></strong></span></p>';
        $presenter = new CataloguePresenter;
        $clean = $presenter->editorBody($html);
        $this->assertStringContainsString('font-family: Times New Roman; font-size: 14pt; color: #0b3326', $clean);
        $this->assertStringContainsString('<strong><em><u>Giới thiệu</u></em></strong>', $clean);
        $this->assertMatchesRegularExpression('~Dòng đầu<br\s*/?>Dòng sau</p><p></p>~', $clean);
        $this->assertSame($clean, $presenter->editorBody($clean));
        $this->assertSame('Một Hai Ba Bốn Năm Sáu Dòng đầu Dòng sau Giới thiệu', (new WebsitePresenter($presenter))->aboutSummary($clean));
    }

    public function test_only_supported_block_alignment_survives_article_sanitization(): void
    {
        $presenter = new CataloguePresenter;
        $html = '<h2 style="text-align:CENTER;color:red">Tiêu đề</h2>'
            .'<p style="text-align:right;position:fixed">Đoạn văn</p>'
            .'<p style="text-align:var(--alignment)">Mặc định</p>'
            .'<div class="tableWrapper"><table><tr><th><p style="text-align:justify">Tiêu đề cột</p></th></tr></table></div>';
        $clean = $presenter->editorBody($html);
        $this->assertStringContainsString('<h2 style="text-align: center">Tiêu đề</h2>', $clean);
        $this->assertStringContainsString('<p style="text-align: right">Đoạn văn</p><p>Mặc định</p>', $clean);
        $this->assertStringContainsString('<th><p style="text-align: justify">Tiêu đề cột</p></th>', $clean);
        $this->assertStringNotContainsString('tableWrapper', $clean);
        $this->assertSame($clean, $presenter->editorBody($clean));
        $this->assertStringNotContainsString('style=', $presenter->cleanBody($html));
    }

    public function test_article_styles_are_scoped_and_limited_to_toolbar_values(): void
    {
        $presenter = new CataloguePresenter;
        $unsafe = '<p style="color:red"><span style="position:fixed; background:url(https://example.test); font-family:Arial,serif; font-size:999pt; color:#123456" onclick="bad()">Nội dung</span></p>'
            .'<span style="font-size:7pt;color:var(--red); font-family: fantasy">Khác</span><script>bad()</script>';
        $clean = $presenter->editorBody($unsafe);
        $this->assertStringNotContainsString('style=', $clean);
        $this->assertStringNotContainsString('bad()', $clean);
        $this->assertStringContainsString('Nội dung', $clean);
        $safe = '<span style="font-size:8pt; font-family:Arial; color:#1D4ED8; display:none">A</span>'
            .'<span style="font-size:72pt; font-family:Georgia">B</span>';
        $this->assertSame('<span style="font-size: 8pt; font-family: Arial; color: #1d4ed8">A</span>'
            .'<span style="font-size: 72pt; font-family: Georgia">B</span>', $presenter->editorBody($safe));
        $this->assertStringNotContainsString('style=', $presenter->cleanBody($safe));
    }
}
