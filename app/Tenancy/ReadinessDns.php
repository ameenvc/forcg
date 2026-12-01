<?php

namespace App\Tenancy;

use RuntimeException;
use Symfony\Component\HttpFoundation\IpUtils;

class ReadinessDns
{
    public function resolve($host, array $visited = [])
    {
        if (count($visited) >= 5 || in_array($host, $visited, true)) { throw new RuntimeException('DNS alias chain is invalid.'); }
        $visited[] = $host;
        $records = @dns_get_record($host, DNS_A | DNS_AAAA | DNS_CNAME);
        if (!$records) { throw new RuntimeException('No DNS answers.'); }
        $addresses = [];
        foreach ($records as $record) {
            if (isset($record['ip'])) { $addresses[] = $record['ip']; }
            if (isset($record['ipv6'])) { $addresses[] = $record['ipv6']; }
            if (($record['type'] ?? '') === 'CNAME') {
                $target = strtolower(rtrim($record['target'] ?? '', '.'));
                if (!filter_var($target, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) { throw new RuntimeException('Invalid DNS alias.'); }
                $addresses = array_merge($addresses, $this->resolve($target, $visited));
            }
        }
        $addresses = array_values(array_unique($addresses));
        if (!$addresses || count($addresses) > 16) { throw new RuntimeException('DNS answers are unavailable or excessive.'); }
        return $addresses;
    }

    public static function publicAddress($ip)
    {
        if (!is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { return false; }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return IpUtils::checkIp($ip, '2000::/3') && !IpUtils::checkIp($ip, ['2001::/32', '2001:db8::/32', '2001:2::/48', '3fff::/20', '2001:10::/28', '2001:20::/28', '2002::/16']);
        }
        return !IpUtils::checkIp($ip, ['0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12', '192.0.0.0/24', '192.0.2.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4']);
    }
}
