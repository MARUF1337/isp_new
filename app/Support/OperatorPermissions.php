<?php

namespace App\Support;

use App\Models\Router;

class OperatorPermissions
{
    public const DAYS = [1, 3, 5, 7, 10, 15, 20, 30];

    public static function groups(): array
    {
        $groups = [];
        foreach (['pppoe' => 'PPPoE', 'hotspot' => 'Hotspot'] as $key => $label) {
            $groups[$label] = [];
            foreach (['users' => 'View users', 'create' => 'Create users', 'enable' => 'Enable users', 'disable' => 'Disable users', 'disconnect' => 'Disconnect sessions', 'log' => 'View session log'] as $action => $name) {
                $groups[$label][$key.'.'.$action] = $name;
            }
        }
        $groups['Client management'] = [
            'client.info' => 'View information', 'client.update' => 'Edit information',
            'client.renew' => 'Renew subscription', 'client.plan' => 'Change plan', 'client.print' => 'Print client information',
        ];
        $groups['Client form'] = [
            'form.address' => 'Address', 'form.mobile2' => 'Secondary mobile', 'form.static-ip' => 'Static IP',
            'form.require-address' => 'Require address', 'form.custom-id' => 'Edit custom ID',
        ];
        $groups['Visibility'] = ['hide.balance' => 'Hide balance', 'hide.credit' => 'Hide credit limit', 'hide.history' => 'Hide recharge history'];
        foreach (self::DAYS as $days) {
            $groups['Renewal allowance']['renew.'.$days] = $days.' '.($days === 1 ? 'day' : 'days');
        }
        $groups['Renewal allowance']['renew.any'] = 'Any duration';
        $groups['Servers'] = Router::orderBy('name')->get(['id', 'name'])->mapWithKeys(fn ($router) => ['server.'.$router->id => $router->name])->all();

        return $groups;
    }
}
