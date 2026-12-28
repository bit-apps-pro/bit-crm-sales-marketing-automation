<?php

use BitApps\Crm\Config;
use BitApps\Crm\Helpers\Hash;

/**
 * @internal
 *
 * @coversNothing
 */
class HashTest extends BaseTestCase
{
    public function setUp() : void
    {
        parent::setUp();
    }

    public function tearDown() : void
    {
        parent::tearDown();
    }

    /**
     * @group api
     */
    public function testEncrypt()
    {
        $data = 'Hello World !';
        $encrypted = Hash::encrypt($data);
        $this->assertEquals($data, Hash::decrypt($encrypted));
    }

    /**
     * New values are tagged v2 and round-trip through the UUID key.
     *
     * @group api
     */
    public function testNewValuesUseTheV2Prefix()
    {
        $encrypted = Hash::encrypt('app-password-123');

        $this->assertStringStartsWith('v2:', $encrypted);
        $this->assertSame('app-password-123', Hash::decrypt($encrypted));
    }

    /**
     * A value written with the old (VAR_PREFIX . time()) key, with no prefix, still
     * decrypts. This is what keeps saved IMAP and calendar passwords readable after
     * the key change.
     *
     * @group api
     */
    public function testLegacyValuesStillDecrypt()
    {
        $legacyKey = Config::VAR_PREFIX . '1798009697';
        Config::updateOption('secret_key', $legacyKey, true);

        $plaintext = 'legacy-secret';
        $ivLength = openssl_cipher_iv_length(Hash::CIPHER);
        $iv = openssl_random_pseudo_bytes($ivLength);
        $legacyValue = urlencode($iv . openssl_encrypt($plaintext, Hash::CIPHER, $legacyKey, 0, $iv));

        $this->assertStringStartsNotWith('v2:', $legacyValue);
        $this->assertSame($plaintext, Hash::decrypt($legacyValue));
    }
}
