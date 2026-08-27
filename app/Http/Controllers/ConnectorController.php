<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\JiraConnection;

class ConnectorController extends Controller
{
    public function index()
    {
        $jiraConnection = JiraConnection::current();

        $devices = Device::where('status', 'paired')
            ->orderBy('name')
            ->get([
                'device_id',
                'name',
                'site',
                'location',
                'jira_dashboard_id',
            ]);

        return view('connectors.index', [
            'jiraConnection' => $jiraConnection,
            'devices' => $devices,
        ]);
    }
}