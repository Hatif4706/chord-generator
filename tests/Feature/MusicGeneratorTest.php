<?php

namespace Tests\Feature;

use App\Models\ChordHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MusicGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private const INPUT = [
        'genre' => 'Pop', 'family' => 'C-Major Family', 'pola' => 'Pola 1',
        'instruments' => ['Piano', 'Bass'], 'bpm' => 100,
    ];

    private string $audioDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->audioDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'chord-test-' . uniqid();
        File::makeDirectory($this->audioDir);
        config(['services.music_api.audio_path' => $this->audioDir]);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->audioDir);
        parent::tearDown();
    }

    private function history(string $sessionId, string $filename = 'lagu_a.mp3'): ChordHistory
    {
        File::put("{$this->audioDir}/{$filename}", '0123456789');

        return ChordHistory::create([
            ...self::INPUT,
            'session_id' => $sessionId,
            'result_data' => ['filename' => $filename, 'total_chords' => 0, 'sequence' => []],
        ]);
    }

    /** Kirim cookie sesi yang sama di setiap request, seperti browser. */
    private function sessionId(): string
    {
        $id = str_repeat('a', 40);
        $this->withCredentials()->withCookie(config('session.cookie'), $id);

        return $id;
    }

    public function test_page_opens_even_when_the_python_api_is_down(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));

        $this->get('/')->assertRedirect('/music');
        $this->get('/music')->assertOk()->assertSee('C-Major Family');
        $this->postJson('/music/generate', self::INPUT)->assertStatus(503)->assertJson(['success' => false]);
        $this->assertDatabaseEmpty('chord_histories');
    }

    public function test_generate_saves_history_for_this_session(): void
    {
        $id = $this->sessionId();
        Http::fake(['*/generate' => Http::response([
            'status' => 'ok', 'filename' => 'lagu_x.mp3', 'total_chords' => 1,
            'sequence' => [['seksi' => 'Verse 1 (Rep 1)', 'akor' => 'C', 'notes' => ['C4']]],
        ])]);

        $this->postJson('/music/generate', self::INPUT)
            ->assertOk()
            ->assertJsonPath('data.mp3_url', url('music/audio/lagu_x.mp3'));

        $this->assertDatabaseHas('chord_histories', ['session_id' => $id, 'bpm' => 100]);
        $this->getJson('/music/history')->assertJsonPath('histories.0.filename', 'lagu_x.mp3');
    }

    public function test_generate_rejects_bad_input_and_passes_on_api_errors(): void
    {
        Http::fake(['*/generate' => Http::response(['detail' => 'Pola tidak ditemukan'], 400)]);

        $this->postJson('/music/generate', [...self::INPUT, 'bpm' => 20])->assertJsonValidationErrors('bpm');
        $this->postJson('/music/generate', [...self::INPUT, 'instruments' => []])->assertJsonValidationErrors('instruments');
        Http::assertNothingSent();

        $this->postJson('/music/generate', self::INPUT)->assertStatus(400)->assertJsonPath('message', 'Pola tidak ditemukan');
    }

    public function test_another_sessions_history_is_hidden_and_cannot_be_deleted(): void
    {
        $this->sessionId();
        $other = $this->history('sesi-orang-lain');

        $this->getJson('/music/history')->assertExactJson(['histories' => []]);
        $this->deleteJson("/music/history/{$other->id}")->assertNotFound();

        $this->assertModelExists($other);
        $this->assertFileExists("{$this->audioDir}/lagu_a.mp3");
    }

    public function test_deleting_own_history_also_deletes_the_mp3(): void
    {
        $own = $this->history($this->sessionId());

        $this->deleteJson("/music/history/{$own->id}")->assertOk();

        $this->assertModelMissing($own);
        $this->assertFileDoesNotExist("{$this->audioDir}/lagu_a.mp3");
    }

    public function test_audio_supports_seeking_and_download(): void
    {
        $this->history('x');

        $this->get('/music/audio/lagu_a.mp3', ['Range' => 'bytes=2-5'])
            ->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 2-5/10');
        $this->get('/music/audio/lagu_a.mp3?dl=1')->assertDownload('lagu_a.mp3');
        $this->get('/music/audio/tidak_ada.mp3')->assertNotFound();
    }

    public function test_audio_route_never_leaves_the_song_folder(): void
    {
        $secret = dirname($this->audioDir) . DIRECTORY_SEPARATOR . 'rahasia.mp3';
        File::put($secret, 'rahasia');

        try {
            foreach ([$secret, '../rahasia.mp3', '..\\rahasia.mp3', '.env'] as $name) {
                $this->get('/music/audio/' . rawurlencode($name))->assertNotFound();
            }
        } finally {
            File::delete($secret);
        }
    }
}
