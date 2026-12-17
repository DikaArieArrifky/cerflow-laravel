<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AIService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AIServiceTest extends TestCase
{
    use \Illuminate\Foundation\Testing\DatabaseTransactions;

    protected User $guru;
    protected User $siswa;
    protected AIService $aiService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->aiService = new AIService();

        $this->guru = User::firstOrCreate(
            ['username' => 'guru_ai_test'],
            [
                'namalengkap'    => 'Guru AI Test',
                'password'       => 'secret123',
                'role'           => 'guru',
                'gemini_api_key' => 'fake-guru-gemini-key',
            ]
        );

        $this->siswa = User::firstOrCreate(
            ['username' => 'siswa_ai_test'],
            [
                'namalengkap' => 'Siswa AI Test',
                'password'    => 'secret123',
                'role'        => 'siswa',
            ]
        );
    }

    public function test_valid_mocked_gemini_extraction(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        [
                                            'claim'     => 'Fotosintesis menghasilkan oksigen.',
                                            'evidence'  => 'Gelembung gas terkumpul pada tabung reaksi tanaman hidrila.',
                                            'reasoning' => 'Oksigen adalah produk samping reaksi terang fotosintesis.',
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $triplets = $this->aiService->extractCER('Teks percobaan Ingenhousz menunjukkan bahwa...', 'test-key-123');

        $this->assertIsArray($triplets);
        $this->assertCount(1, $triplets);
        $this->assertEquals('Fotosintesis menghasilkan oksigen.', $triplets[0]['claim']);
        $this->assertEquals('Gelembung gas terkumpul pada tabung reaksi tanaman hidrila.', $triplets[0]['evidence']);
        $this->assertEquals('Oksigen adalah produk samping reaksi terang fotosintesis.', $triplets[0]['reasoning']);
    }

    public function test_malformed_response_handling(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Bukan format json yang valid sama sekali'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = $this->aiService->extractCER('Teks contoh', 'test-key-123');

        $this->assertFalse($result);
        $this->assertNotEmpty($this->aiService->getLastError());
    }

    public function test_api_error_handling(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'code'    => 400,
                    'message' => 'API key not valid. Please pass a valid API key.',
                    'status'  => 'INVALID_ARGUMENT',
                ],
            ], 400),
        ]);

        $result = $this->aiService->extractCER('Teks percobaan', 'invalid-key');

        $this->assertFalse($result);
        $this->assertStringContainsString('API key not valid', $this->aiService->getLastError());
    }

    public function test_api_timeout_handling(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => function () {
                throw new ConnectionException('Connection timed out after 25000 milliseconds');
            },
        ]);

        $result = $this->aiService->extractCER('Teks percobaan', 'test-key');

        $this->assertFalse($result);
        $this->assertStringContainsString('timed out', $this->aiService->getLastError());
    }

    public function test_missing_api_key_rejected(): void
    {
        $result = $this->aiService->extractCER('Teks bacaan', '');

        $this->assertFalse($result);
        $this->assertStringContainsString('API Key belum diatur', $this->aiService->getLastError());
    }

    public function test_api_extract_endpoint_works_for_guru(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        [
                                            'claim'     => 'Klaim Ilmiah 1',
                                            'evidence'  => 'Bukti 1',
                                            'reasoning' => 'Penalaran 1',
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->guru)->postJson(route('api.ai.extract'), [
            'text' => 'Ini adalah teks materi ilmiah yang cukup panjang untuk ekstraksi CER.',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'data'   => [
                [
                    'claim'     => 'Klaim Ilmiah 1',
                    'evidence'  => 'Bukti 1',
                    'reasoning' => 'Penalaran 1',
                ],
            ],
        ]);
    }

    public function test_api_test_endpoint_connection_successful(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => []], 200),
        ]);

        $response = $this->actingAs($this->guru)->postJson(route('api.ai.test'), [
            'gemini_api_key' => 'valid-test-key',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status'  => 'success',
            'message' => 'Connection successful! API Key valid.',
        ]);
    }

    public function test_gemini_only_needs_an_api_key(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => []])]);
        $data = ['provider' => 'gemini', 'api_key' => 'new-google-key'];
        $this->actingAs($this->guru)->postJson(route('api.ai.test'), $data)->assertOk();
        $this->post(route('admin.settings.update'), $data)->assertSessionHasNoErrors();
        $this->assertSame('new-google-key', $this->guru->fresh()->gemini_api_key);
    }

    public function test_siswa_authorization_rejected_for_ai_endpoints(): void
    {
        // Siswa cannot call extract
        $resExtract = $this->actingAs($this->siswa)->postJson(route('api.ai.extract'), [
            'text' => 'Teks coba-coba oleh siswa',
        ]);
        $resExtract->assertStatus(403);

        // Siswa cannot call test connection
        $resTest = $this->actingAs($this->siswa)->postJson(route('api.ai.test'), [
            'gemini_api_key' => 'key',
        ]);
        $resTest->assertStatus(403);
    }

    public function test_legacy_router_profile_is_available_as_openai_without_reentering_the_key(): void
    {
        $url = 'http://127.0.0.1:20128/v1';
        config(['services.router_urls' => [$url]]);
        $this->guru->ai_settings = [
            'provider' => '9router', 'router_url' => $url, 'router_key' => 'legacy-secret',
            '9router_model' => 'old/model',
        ];
        $this->guru->save();
        $this->actingAs($this->guru)->get('/admin/settings')->assertOk()
            ->assertViewHas('activeProvider', 'openai')->assertDontSee('9Router')->assertDontSee('legacy-secret');
        $this->assertSame('old/model', AIService::profiles()['openai']['model']);
        $this->assertSame('legacy-secret', $this->aiService->resolveApiKey());
        $this->post(route('admin.settings.update'), [
            'provider' => 'openai', 'base_url' => $url, 'model' => 'new/model',
        ])->assertSessionHasNoErrors();
        $saved = $this->guru->fresh()->ai_settings;
        $this->assertSame('openai', $saved['provider']);
        $this->assertSame('legacy-secret', $saved['openai_key']);
        $this->assertArrayNotHasKey('router_key', $saved);
    }

    public function test_router_settings_and_extraction(): void
    {
        $this->actingAs($this->guru);
        $url = 'http://127.0.0.1:20128/v1';
        config(['services.router_urls' => [$url, 'https://other.example/v1']]);
        $data = ['provider' => 'openai', 'base_url' => $url.'/', 'model' => 'test/model'];
        Http::fake([
            $url.'/chat/completions' => Http::response(['choices' => [['message' => [
                'content' => '[{"claim":"C","evidence":"E","reasoning":"R"}]',
            ]]]]),
        ]);

        $this->postJson(route('api.ai.test'), $data)->assertUnprocessable();
        $this->postJson(route('api.ai.test'), $data + ['api_key' => 'router-secret'])->assertOk();
        $this->post(route('admin.settings.update'), $data + ['api_key' => 'router-secret'])->assertSessionHasNoErrors();
        $this->guru->refresh();
        $this->assertStringNotContainsString('router-secret', $this->guru->getRawOriginal('ai_settings'));
        $this->get('/admin/settings')->assertOk()->assertDontSee('router-secret');
        $this->postJson(route('api.ai.test'), $data)->assertOk();
        $this->postJson(route('api.ai.extract'), ['text' => 'Science'])->assertOk()->assertJsonPath('data.0.claim', 'C');
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer router-secret')
            && $request['model'] === 'test/model' && str_contains($request['messages'][0]['content'], 'Science'));
        $data['base_url'] = 'https://other.example/v1';
        $this->postJson(route('api.ai.test'), $data)->assertUnprocessable();
        $data['base_url'] = 'https://127.0.0.1/v1';
        $this->postJson(route('api.ai.test'), $data + ['api_key' => 'test'])->assertUnprocessable();
        Http::assertSentCount(3);
    }

    public function test_compatible_providers_keep_their_credentials_and_wire_formats_separate(): void
    {
        $this->actingAs($this->guru);
        $json = '[{"claim":"C","evidence":"E","reasoning":"R"}]';
        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => $json]]],
            ]),
            'https://api.anthropic.com/v1/messages' => Http::response([
                'content' => [['type' => 'thinking'], ['type' => 'text', 'text' => $json]],
            ]),
        ]);

        foreach (['openai', 'anthropic', 'openai'] as $index => $provider) {
            $data = [
                'provider' => $provider, 'base_url' => "https://api.{$provider}.com/v1",
                'model' => 'custom-model',
            ];
            if ($index < 2) {
                $data['api_key'] = $provider.'-secret';
            }
            $this->postJson(route('api.ai.test'), $data)->assertOk();
            $this->post(route('admin.settings.update'), $data)->assertSessionHasNoErrors();
            $this->guru->refresh();
            $this->postJson(route('api.ai.extract'), ['text' => 'Science'])->assertJsonPath('data.0.claim', 'C');
        }
        foreach (Http::recorded() as [$request]) {
            $this->assertSame('custom-model', $request['model']);
            if (str_ends_with($request->url(), '/messages')) {
                $this->assertTrue($request->hasHeader('x-api-key', 'anthropic-secret'));
                $this->assertTrue($request->hasHeader('anthropic-version', '2023-06-01'));
                $this->assertGreaterThan(0, $request['max_tokens']);
            } else {
                $this->assertTrue($request->hasHeader('Authorization', 'Bearer openai-secret'));
            }
        }

        $this->postJson(route('api.ai.test'), [
            'provider' => 'anthropic', 'base_url' => 'https://api.anthropic.com/v1',
            'auth_type' => 'bearer', 'model' => 'custom-model',
        ])->assertOk();
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer anthropic-secret')
            && ! $request->hasHeader('x-api-key'));
    }
}
