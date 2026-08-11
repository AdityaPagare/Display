<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard with telemetry stats and activity.
     */
    public function index(Request $request)
    {
        $realDeviceCount = Device::count();
        $totalDevices = $realDeviceCount > 0 ? $realDeviceCount : 2480;

        $dashStats = [
            [
                'label' => 'Total displays',
                'value' => number_format($totalDevices),
                'unit' => '',
                'color' => '#222222',
                'sub' => '+142 onboarded this month',
            ],
            [
                'label' => 'Online now',
                'value' => '98.4',
                'unit' => '%',
                'color' => '#00A651',
                'sub' => '2,441 displays healthy',
            ],
            [
                'label' => 'Content items',
                'value' => '3',
                'unit' => '',
                'color' => '#222222',
                'sub' => '2 warning · 1 offline > 24h',
            ],
            [
                'label' => 'Active users',
                'value' => '48',
                'unit' => '',
                'color' => '#222222',
                'sub' => 'Across 61 global sites',
            ],
        ];

        $dashRegions = [
            [
                'name' => 'North America',
                'online' => '1,412',
                'total' => '1,420',
                'pct' => '94%',
            ],
            [
                'name' => 'EMEA ',
                'online' => '642',
                'total' => '660',
                'pct' => '95%',
            ],
            [
                'name' => 'APAC',
                'online' => '310',
                'total' => '320',
                'pct' => '97%',
            ],
            [
                'name' => 'LATAM ',
                'online' => '77',
                'total' => '80',
                'pct' => '40%',
            ],
        ];

        $dashActivity = [
            [
                'ini' => 'MG',
                'name' => 'Morgan Grant',
                'action' => 'published "Q3 Safety Metrics" to North America · All displays.',
                'time' => '12 minutes ago',
            ],
            [
                'ini' => 'SC',
                'name' => 'Sarah Chen',
                'action' => 'updated schedule "Cafeteria Menu — Week 27" (recurring Mon–Fri).',
                'time' => '1 hour ago',
            ],
            [
                'ini' => 'DP',
                'name' => 'David Patel',
                'action' => 'onboarded 6 new displays at Singapore Lab (Building 2, Floor 4).',
                'time' => '3 hours ago',
            ],
            [
                'ini' => 'MG',
                'name' => 'Morgan Grant',
                'action' => 'approved "Company All-Hands Countdown" for Global override.',
                'time' => '5 hours ago',
            ],
            [
                'ini' => 'JL',
                'name' => 'Jessica Lee',
                'action' => 'changed role for Marcus Vance from Site Editor to Regional Admin.',
                'time' => 'Yesterday at 16:40',
            ],
        ];

        $dashLive = [
            [
                'title' => 'Company All-Hands Countdown',
                'target' => 'Global · All screens (override)',
                'when' => 'Starts tomorrow · 08:00 UTC',
                'status' => 'Scheduled',
                'pillBg' => '#E9F7FA',
                'pillColor' => '#40AFFF',
            ],
            [
                'title' => 'ddPCR Launch Teaser (60s loop)',
                'target' => 'North America + EMEA · Lobbies',
                'when' => 'Playing now · since Mon',
                'status' => 'Live now',
                'pillBg' => '#CCEDDC',
                'pillColor' => '#008943',
            ],
            [
                'title' => 'Lab Safety Poster — Hazardous Materials',
                'target' => 'Global · Lab entrance displays (340)',
                'when' => 'Playing now · always on',
                'status' => 'Live now',
                'pillBg' => '#CCEDDC',
                'pillColor' => '#008943',
            ],
            [
                'title' => '',
                'target' => '',
                'when' => 'Weekdays · 11:00–14:00',
                'status' => 'Recurring',
                'pillBg' => '#FFF9DD',
                'pillColor' => '#C8920A',
            ],
        ];

        // Fetch real devices if available, otherwise use exact prototype status rows
        $realDevices = Device::latest()->take(5)->get();
        $devices = [];

        if ($realDevices->isNotEmpty()) {
            foreach ($realDevices as $d) {
                $statusColor = match ($d->status) {
                    'paired' => $d->is_online ? '#00A651' : ($d->is_warning ? '#C8920A' : '#C0392B'),
                    'pending' => '#C8920A',
                    default => '#797979',
                };
                $statusLabel = match ($d->status) {
                    'paired' => $d->is_online ? 'Online' : ($d->is_warning ? 'Warning' : 'Offline'),
                    'pending' => 'Pending Approval',
                    default => ucfirst((string) $d->status),
                };

                $devices[] = [
                    'dot' => $statusColor,
                    'n' => $d->device_id,
                    'site' => $d->site ?? 'Hercules HQ',
                    'room' => $d->room ?? ($d->model ?? 'Main Display'),
                    'statusColor' => $statusColor,
                    'statusLabel' => $statusLabel,
                ];
            }
        }

        if (count($devices) === 0) {
            $devices = [
                [
                    'dot' => '#00A651',
                    'n' => 'HQ-LOBBY-01',
                    'site' => 'Hercules HQ',
                    'room' => 'Main Lobby · North Entrance',
                    'statusColor' => '#00A651',
                    'statusLabel' => 'Online',
                ],
                [
                    'dot' => '#00A651',
                    'n' => 'HQ-LAB-B2-04',
                    'site' => 'Hercules HQ',
                    'room' => 'Genomics Lab · Bench 4',
                    'statusColor' => '#00A651',
                    'statusLabel' => 'Online',
                ],
                [
                    'dot' => '#C8920A',
                    'n' => 'EMEA-BAS-03',
                    'site' => 'Basel Office',
                    'room' => 'Customer Experience Center',
                    'statusColor' => '#C8920A',
                    'statusLabel' => 'Warning · High CPU',
                ],
                [
                    'dot' => '#00A651',
                    'n' => 'APAC-SIN-02',
                    'site' => 'Singapore Lab',
                    'room' => 'Building 2 · Reception',
                    'statusColor' => '#00A651',
                    'statusLabel' => 'Online',
                ],
                [
                    'dot' => '#C0392B',
                    'n' => 'HQ-CAFE-02',
                    'site' => 'Hercules HQ',
                    'room' => 'Cafeteria 1 · Display B',
                    'statusColor' => '#C0392B',
                    'statusLabel' => 'Offline · 4h',
                ],
            ];
        }

        return view('dashboard', compact('dashStats', 'dashRegions', 'dashActivity', 'dashLive', 'devices', 'totalDevices'));
    }
}
