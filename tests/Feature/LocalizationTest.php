<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use Fixtures, RefreshDatabase;

    private function flatten(array $a, string $p = ''): array
    {
        $out = [];
        foreach ($a as $k => $v) {
            if (is_array($v) && ! array_is_list($v)) {
                $out += $this->flatten($v, "$p$k.");
            } else {
                $out["$p$k"] = true;
            }
        }

        return $out;
    }

    public function test_all_languages_have_the_same_keys(): void
    {
        $fr = $this->flatten(require lang_path('fr/app.php'));
        foreach (['ar', 'en'] as $l) {
            $other = $this->flatten(require lang_path("$l/app.php"));
            $this->assertSame([], array_keys(array_diff_key($fr, $other)), "Missing in $l");
            $this->assertSame([], array_keys(array_diff_key($other, $fr)), "Extra in $l");
        }
    }

    public function test_switching_language_changes_direction(): void
    {
        $this->buildFixtures();
        $this->actingAs($this->admin)->get('/locale/ar');
        $this->get('/')->assertOk()->assertSee('dir="rtl"', false)->assertSee('لوحة التحكم');
        $this->get('/locale/en');
        $this->get('/')->assertOk()->assertSee('dir="ltr"', false)->assertSee('Dashboard');
        $this->assertSame('en', $this->admin->fresh()->locale);
    }
}
