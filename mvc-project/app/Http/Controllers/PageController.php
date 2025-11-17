<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class PageController extends Controller
{
    public function home()
    {
        return view('home');
    }

    public function editor()
    {
        return view('editor');
    }

    public function saveEditor(Request $request)
    {
        $data = $request->validate([
            'content' => 'required|string',
        ]);

        Storage::disk('local')->put('editor.txt', $data['content']);

        return redirect()->route('editor')->with('status', 'Saved.');
    }

    public function contact()
    {
        return view('contact');
    }

    public function showLogin()
    {
        return view('ui_templates.login');
    }

    public function showEmailEvent()
    {
        return view('ui_templates.email_event', [
            'name'           => 'John',
            'surname'        => 'Doe',
            'event_name'     => 'Kontakt przez stronę',
            'event_date'     => now()->format('Y-m-d'),
            'event_location' => 'Online',
        ]);
    }

    public function showEmailAccess()
    {
        return view('ui_templates.email_access', [
            'user' => [
                'name'  => 'Guest',
                'email' => 'guest@example.com',
                'role'  => 'Viewer',
            ],
            'access' => [
                'features'   => ['Gallery upload', 'Editor', 'Contact form'],
                'granted_at' => now()->format('Y-m-d H:i'),
            ],
        ]);
    }

    public function showDirectory(Request $request)
    {
        $base = base_path();
        $default = storage_path('app');
        $requested = $request->get('path');

        if ($requested) {
            $candidate = str_starts_with($requested, DIRECTORY_SEPARATOR)
                ? $requested
                : ($base . DIRECTORY_SEPARATOR . $requested);
        } else {
            $candidate = $default;
        }

        $resolved = realpath($candidate) ?: $candidate;
        if (!$resolved || strpos($resolved, $base) !== 0) {
            $resolved = $default;
        }

        $items = [];
        $dirCount = 0;
        $fileCount = 0;
        $totalSize = 0;

        if (is_dir($resolved) && is_readable($resolved)) {
            foreach (scandir($resolved) as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $full = $resolved . DIRECTORY_SEPARATOR . $entry;
                $isDir = is_dir($full);
                $type = $isDir ? '' : (pathinfo($full, PATHINFO_EXTENSION) ?: 'file');
                $perm = [
                    'read' => is_readable($full),
                    'write' => is_writable($full),
                    'exec' => is_executable($full),
                ];

                if ($isDir) {
                    $dirCount++;
                } else {
                    $fileCount++;
                    $totalSize += is_file($full) ? (filesize($full) ?: 0) : 0;
                }

                $items[] = [
                    'is_dir' => $isDir,
                    'name' => $entry,
                    'type' => $type,
                    'permissions' => $perm,
                ];
            }
        }

        $stats = [
            'dir_count' => $dirCount,
            'file_count' => $fileCount,
            'total_size' => round($totalSize / (1024 * 1024), 2),
        ];

        return view('ui_templates.directory', [
            'path' => $resolved,
            'items' => $items,
            'stats' => $stats,
        ]);
    }

    public function sendMail(Request $request)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:100',
            'email'   => 'required|email',
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:2000',
        ]);

        $to = env('MAIL_TO_ADDRESS');
        if (!$to) {
            // Если адрес получателя не задан, используем адрес отправителя как fallback
            $to = config('mail.from.address');
        }

        $subject = $data['subject'] ?? 'Kontakt z formularza';

        // Сформировать HTML-содержимое на основе лёгкого шаблона ui_templates/email_contact.twig
        $html = view('ui_templates.email_contact', [
            'subject'    => $subject,
            'name'       => $data['name'],
            'email'      => $data['email'],
            'message'    => $data['message'],
            'created_at' => now()->format('Y-m-d H:i'),
        ])->render();

        // Текстовая версия для лучшей доставляемости
        $text = "Temat: {$subject}\n" .
                "Od: {$data['name']} <{$data['email']}>\n" .
                "Data: " . now()->format('Y-m-d H:i') . "\n\n" .
                $data['message'];

        try {
            Mail::send([], [], function ($message) use ($to, $subject, $html, $text, $data) {
                $message->to($to)
                    ->subject($subject)
                    ->from(config('mail.from.address'), config('mail.from.name'))
                    ->replyTo($data['email'], $data['name'])
                    ->html($html)
                    ->text($text);
            });

            return redirect()->route('contact')->with('status', 'Wiadomość wysłana.');
        } catch (\Throwable $e) {
            Log::error('Mail send failed: ' . $e->getMessage());
            return redirect()->route('contact')->with('status', 'Nie udało się wysłać wiadomości. Sprawdź ustawienia poczty.');
        }
    }
}
