<?php

namespace App\Tests;

use PHPUnit\Framework\TestSuite;
use Symfony\Bridge\PhpUnit\SymfonyTestsListener as BaseSymfonyTestsListener;

/**
 * Listener of symfony/phpunit-bridge, whose messages are written to stderr.
 *
 * The listener of the bridge echoes "Testing <suite>" when the test suite starts. PHP then considers
 * the headers as sent, even in CLI, and session_id() fails in the functional tests
 * ("Session ID cannot be changed after headers have already been sent").
 */
class SymfonyTestsListener extends BaseSymfonyTestsListener
{
    public function startTestSuite(TestSuite $suite): void
    {
        ob_start();

        try {
            parent::startTestSuite($suite);
        } finally {
            $output = ob_get_clean();

            if ($output !== '' && $output !== false) {
                fwrite(STDERR, $output);
            }
        }
    }
}
