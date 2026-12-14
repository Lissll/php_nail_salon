<?php

namespace App\Services;

use App\Models\ContactSetting;

class ContactService
{
    public function get(): ContactSetting
    {
        return ContactSetting::firstOrCreate([], [
            'phone' => '',
            'email' => '',
            'address' => '',
            'working_hours' => '',
            'map_url' => '',
        ]);
    }

    public function update(array $data): ContactSetting
    {
        $settings = $this->get();
        $settings->update($data);

        return $settings;
    }
}