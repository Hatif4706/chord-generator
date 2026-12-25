<?php

namespace App\Http\Controllers;

use App\Models\ChordHistory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class MusicGeneratorController extends Controller
{
    private string $apiBase;

    public function __construct()
    {
        $this->apiBase = config('services.music_api.url');
    }

    // ------------------------------------------------
    // Cek status Python API
    // ------------------------------------------------
    public function apiStatus()
    {
        try {
            $response = Http::timeout(3)->get("{$this->apiBase}/");
            return response()->json(['online' => $response->successful()]);
        } catch (\Exception $e) {
            return response()->json(['online' => false]);
        }
    }

    // ------------------------------------------------
    // Halaman utama
    // ------------------------------------------------
    public function index()
    {
        try {
            $response = Http::timeout(5)->get("{$this->apiBase}/options");
            $options  = $response->successful() ? $response->json() : $this->defaultOptions();
        } catch (\Exception $e) {
            $options = $this->defaultOptions();
        }

        return view('music.generator', compact('options'));
    }

    // ------------------------------------------------
    // Generate musik — simpan ke history
    // ------------------------------------------------
    public function generate(Request $request)
    {
        $input = $request->validate([
            'genre'         => 'required|string',
            'family'        => 'required|string',
            'pola'          => 'required|string',
            'instruments'   => 'required|array|min:1',
            'instruments.*' => 'string|distinct',
            'bpm'           => 'required|integer|min:60|max:200',
        ]);
        $input['bpm'] = (int) $input['bpm'];

        // Render bisa lebih lama dari batas 30 detik bawaan PHP
        set_time_limit(130);

        try {
            $response = Http::timeout(120)->post("{$this->apiBase}/generate", $input);
        } catch (ConnectionException $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat terhubung ke Python API. Pastikan server berjalan di ' . $this->apiBase,
            ], 503);
        }

        if (! $response->successful()) {
            return response()->json([
                'success' => false,
                'message' => $response->json('detail') ?? 'Gagal menghubungi Python API',
            ], $response->status());
        }

        $data    = $response->json();
        $history = ChordHistory::create([
            ...$input,
            'session_id'  => session()->getId(),
            'result_data' => [
                'filename'     => $data['filename'],
                'total_chords' => $data['total_chords'],
                'sequence'     => $data['sequence'],
            ],
        ]);

        $data['mp3_url']    = route('music.audio', ['filename' => $data['filename']]);
        $data['history_id'] = $history->id;

        return response()->json(['success' => true, 'data' => $data]);
    }

    // ------------------------------------------------
    // Serve audio — ?dl=1 untuk download
    // Nama file dibatasi oleh pola di routes/web.php
    // ------------------------------------------------
    public function serveAudio(Request $request, string $filename)
    {
        $path = $this->audioPath($filename);
        abort_unless(is_file($path), 404, 'File audio tidak ditemukan');

        $headers = ['Content-Type' => 'audio/mpeg'];

        return $request->query('dl') === '1'
            ? response()->download($path, $filename, $headers)
            : response()->file($path, $headers);
    }

    // ------------------------------------------------
    // Ambil list history milik sesi ini (JSON, dipanggil dari JS)
    // ------------------------------------------------
    public function historyList()
    {
        $histories = $this->ownHistories()
            ->latest()
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn($h) => [
                'id'         => $h->id,
                'genre'      => $h->genre,
                'family'     => $h->family,
                'pola'       => $h->pola,
                'bpm'        => $h->bpm,
                'instruments'=> $h->instruments,
                'created_at' => $h->created_at->locale('id')->diffForHumans(),
                'filename'   => $h->result_data['filename'] ?? null,
                'sequence'   => $h->result_data['sequence'] ?? [],
                'total_chords' => $h->result_data['total_chords'] ?? 0,
            ]);

        return response()->json(['histories' => $histories]);
    }

    // ------------------------------------------------
    // Hapus satu history beserta file MP3-nya
    // ------------------------------------------------
    public function deleteHistory(int $history)
    {
        $row = $this->ownHistories()->findOrFail($history);
        $row->delete();

        if ($filename = $row->result_data['filename'] ?? null) {
            File::delete($this->audioPath($filename));
        }

        return response()->json(['status' => 'deleted']);
    }

    private function ownHistories()
    {
        return ChordHistory::where('session_id', session()->getId());
    }

    private function audioPath(string $filename): string
    {
        return config('services.music_api.audio_path') . DIRECTORY_SEPARATOR . $filename;
    }

    // ------------------------------------------------
    // Default options
    // ------------------------------------------------
    private function defaultOptions(): array
    {
        return [
            'genres'      => ['Pop', 'Jazz', 'Classic'],
            'families'    => [
                'Pop'     => ['C-Major Family'],
                'Jazz'    => ['D-Minor Family'],
                'Classic' => ['G-Major Family'],
            ],
            'polas'       => ['Pola 1', 'Pola 2', 'Pola 3'],
            'instruments' => ['Piano', 'Guitar', 'Bass', 'Strings', 'Synth Pad'],
            'bpm_range'   => ['min' => 60, 'max' => 200, 'default' => 100],
        ];
    }
}
