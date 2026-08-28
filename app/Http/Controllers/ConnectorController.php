<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\JiraConnection;
use App\Models\PowerBiConnection;

class ConnectorController extends Controller
{
    public function index()
    {
        $jiraConnection = JiraConnection::current();
        $powerBiConnection = PowerBiConnection::current();

        $devices = Device::where('status', 'paired')
            ->orderBy('name')
            ->get([
                'device_id',
                'name',
                'site',
                'location',
                'jira_dashboard_id',
                'powerbi_report_id',
            ]);

        return view('connectors.index', [
            'jiraConnection' => $jiraConnection,
            'powerBiConnection' => $powerBiConnection,
            'devices' => $devices,
        ]);
    }
}
