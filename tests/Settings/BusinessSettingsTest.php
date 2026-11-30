<?php

use BitApps\Crm\Deps\BitApps\WPKit\Helpers\JSON;
use BitApps\Crm\Model\Setting;
use BitApps\Crm\Services\BusinessSettingService;
use BitApps\Crm\Services\CountryService;

/**
 * The business address is stored as codes, like the entity addresses, and shown as names.
 *
 * @internal
 *
 * @coversNothing
 */
class BusinessSettingsTest extends BaseTestCase
{
    private $savedSetting;

    public function setUp(): void
    {
        parent::setUp();

        $setting = Setting::findOne(['setting_key' => BusinessSettingService::SETTING_KEY]);
        $this->savedSetting = empty($setting) ? null : $setting->setting_value;
        Setting::where('setting_key', BusinessSettingService::SETTING_KEY)->delete();
    }

    public function tearDown(): void
    {
        Setting::where('setting_key', BusinessSettingService::SETTING_KEY)->delete();

        if ($this->savedSetting !== null) {
            Setting::insert(['setting_key' => BusinessSettingService::SETTING_KEY, 'setting_value' => $this->savedSetting]);
        }

        parent::tearDown();
    }

    /**
     * A typed country and state (older installs) are saved as codes.
     *
     * @test
     *
     * @group api
     */
    public function storeSavesCodes()
    {
        $this->call('POST', 'settings/business/store', ['name' => 'Muster GmbH', 'email' => 'info@example.com', 'country' => 'Germany', 'state' => 'Bavaria']);

        $response = JSON::maybeDecode($this->_last_response, true);
        $stored = BusinessSettingService::getSettings();

        $this->assertSame('success', $response['status']);
        $this->assertSame('DE', $stored['country']);
        $this->assertSame((new CountryService())->getStateCode('DE', 'Bavaria'), $stored['state']);
        $this->assertNotSame('Bavaria', $stored['state']);
    }

    /**
     * A value from before the country list still loads into the selects as a code.
     *
     * @test
     *
     * @group api
     */
    public function showReturnsCodesForTypedValues()
    {
        BusinessSettingService::store(['name' => 'Muster GmbH', 'email' => 'info@example.com', 'country' => 'germany', 'state' => 'Berlin']);

        $this->call('GET', 'settings/business/show');

        $response = JSON::maybeDecode($this->_last_response, true);

        $this->assertSame('DE', $response['data']['country']);
        $this->assertSame((new CountryService())->getStateCode('DE', 'Berlin'), $response['data']['state']);
    }

    /**
     * A country nobody can match stays as typed, so nothing is lost.
     *
     * @test
     *
     * @group api
     */
    public function unknownCountryKeptAsTyped()
    {
        BusinessSettingService::store(['name' => 'Muster GmbH', 'email' => 'info@example.com', 'country' => 'Atlantis', 'state' => 'Nowhere']);

        $this->call('POST', 'settings/business/update', ['name' => 'Muster GmbH', 'email' => 'info@example.com', 'country' => 'Atlantis', 'state' => 'Nowhere']);

        $stored = BusinessSettingService::getSettings();

        $this->assertSame('Atlantis', $stored['country']);
        $this->assertSame('Nowhere', $stored['state']);
    }

    /**
     * Invoices and customer pages print names, whether codes or older typed names are stored.
     *
     * @test
     *
     * @group api
     */
    public function labelsForDisplay()
    {
        $countryService = new CountryService();
        $stateCode = $countryService->getStateCode('DE', 'Bavaria');

        $this->assertSame(['country' => 'Germany', 'state' => 'Bavaria'], $countryService->formatBusinessAddressLabels(['country' => 'DE', 'state' => $stateCode]));
        $this->assertSame(['country' => 'Germany', 'state' => 'Bavaria'], $countryService->formatBusinessAddressLabels(['country' => 'Germany', 'state' => 'Bavaria']));
        $this->assertSame(['name' => 'X'], $countryService->formatBusinessAddressLabels(['name' => 'X']));
    }
}
