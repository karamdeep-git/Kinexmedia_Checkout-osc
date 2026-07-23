<?php

declare(strict_types=1);

namespace Kinexmedia\Checkout\Plugin\Checkout;

use Magento\Checkout\Model\DefaultConfigProvider;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Limits checkout payment radios to configured method codes when OSC + allowlist are enabled.
 */
class DefaultConfigProviderPlugin
{
    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    public function afterGetConfig(DefaultConfigProvider $subject, array $result): array
    {
        if (!$this->isOscEnabled() || !$this->isPaymentAllowlistEnabled()) {
            return $result;
        }

        $allowed = $this->getAllowedPaymentCodes();
        if ($allowed === []) {
            return $result;
        }

        if (!isset($result['paymentMethods']) || !is_array($result['paymentMethods'])) {
            return $result;
        }

        $original = $result['paymentMethods'];
        $filtered = array_values(array_filter(
            $original,
            static function (array $method) use ($allowed): bool {
                $code = strtolower((string) ($method['code'] ?? ''));

                return $code !== '' && in_array($code, $allowed, true);
            }
        ));

        // Fail-open: if nothing matches the allowlist, keep store methods (avoid blank Payment step).
        if ($filtered !== []) {
            $result['paymentMethods'] = $filtered;
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private function getAllowedPaymentCodes(): array
    {
        $raw = (string) $this->scopeConfig->getValue(
            'kinexmedia/checkout/payment_allowlist',
            ScopeInterface::SCOPE_STORE
        );
        $parts = array_map('trim', explode(',', strtolower($raw)));
        $parts = array_filter($parts, static function (string $c): bool {
            return $c !== '';
        });

        return array_values(array_unique($parts));
    }

    private function isOscEnabled(): bool
    {
        return (bool) $this->scopeConfig->getValue(
            'kinexmedia/checkout/enable_osc',
            ScopeInterface::SCOPE_STORE
        );
    }

    private function isPaymentAllowlistEnabled(): bool
    {
        return (bool) $this->scopeConfig->getValue(
            'kinexmedia/checkout/enable_payment_allowlist',
            ScopeInterface::SCOPE_STORE
        );
    }
}
