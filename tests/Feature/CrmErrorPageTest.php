<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CrmErrorPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        $this->withoutMiddleware(TrackVisitor::class);

        Route::domain(config('app.crm_domain'))->middleware('web')->group(function (): void {
            Route::match(['get', 'post'], '/__test/errors/500', function (): never {
                throw new RuntimeException('Private server exception details');
            });
            Route::get('/__test/errors/422', function (): never {
                abort(422, 'Private validation exception details');
            });
            Route::post('/__test/errors/json', function (): never {
                throw new HttpResponseException(response()->json(['data' => ['name' => ['Required field']]], 422));
            });
            Route::post('/__test/errors/validate', function (Request $request): array {
                return $request->validate(['name' => ['required', 'string']]);
            });
        });

        Route::domain('other.example')->get('/__test/errors/500', function (): never {
            throw new RuntimeException('Private server exception details');
        });
    }

    /** @return array<string, array{int, string, string}> */
    public static function errorPages(): array
    {
        return [
            'server error in Arabic' => [500, 'ar', 'حدث خطأ غير متوقع'],
            'invalid request in Arabic' => [422, 'ar', 'تعذّر إتمام الطلب'],
            'server error in English' => [500, 'en', 'Something went wrong'],
            'invalid request in English' => [422, 'en', 'We could not complete your request'],
        ];
    }

    #[DataProvider('errorPages')]
    public function test_crm_browser_errors_render_branded_localized_pages(int $status, string $locale, string $title): void
    {
        $this->withSession(['crm_locale' => $locale]);
        app()->setLocale($locale);

        $this->get($this->crmUrl('/__test/errors/'.$status))
            ->assertStatus($status)
            ->assertSee($title)
            ->assertSee('Chat Business')
            ->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false)
            ->assertSee('name="robots" content="noindex, nofollow"', false)
            ->assertSee(route('crm.dashboard'))
            ->assertDontSee('Private server exception details')
            ->assertDontSee('Private validation exception details')
            ->assertDontSee('pc-sidebar');
    }

    /** @return array<string, array{int}> */
    public static function errorStatuses(): array
    {
        return ['server error' => [500], 'invalid request' => [422]];
    }

    #[DataProvider('errorStatuses')]
    public function test_json_errors_keep_json_responses(int $status): void
    {
        $this->getJson($this->crmUrl('/__test/errors/'.$status))
            ->assertStatus($status)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message'])
            ->assertDontSee('error-shell');
    }

    public function test_existing_json_validation_payloads_are_preserved_for_browser_requests(): void
    {
        $this->post($this->crmUrl('/__test/errors/json'))
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('data.name.0', 'Required field');
    }

    public function test_normal_form_validation_still_redirects_back_with_errors(): void
    {
        $previousUrl = $this->crmUrl('/previous-form');

        $this->from($previousUrl)
            ->post($this->crmUrl('/__test/errors/validate'))
            ->assertRedirect($previousUrl)
            ->assertSessionHasErrors('name');
    }

    public function test_failed_post_requests_do_not_offer_to_repeat_the_submission(): void
    {
        $this->post($this->crmUrl('/__test/errors/500'))
            ->assertStatus(500)
            ->assertSee('error-shell')
            ->assertDontSee('class="error-retry"', false);
    }

    public function test_debug_mode_keeps_framework_diagnostics(): void
    {
        config(['app.debug' => true]);

        $this->get($this->crmUrl('/__test/errors/500'))
            ->assertStatus(500)
            ->assertSee('Private server exception details')
            ->assertDontSee('<div class="error-shell">', false);
    }

    public function test_other_domains_keep_their_existing_error_page(): void
    {
        $this->get('http://other.example/__test/errors/500')
            ->assertStatus(500)
            ->assertDontSee('error-shell');
    }

    private function crmUrl(string $path): string
    {
        return 'https://'.config('app.crm_domain').$path;
    }
}
