<?php

namespace Ten50\Insights\Widgets;

class TopSources extends TopList
{
    protected static ?int $sort = -37;

    public const CHANNELS = [
        'direct' => 'Direct (adres getypt of bladwijzer)',
        'organicSearch' => 'Zoekmachines zoals Google',
        'organicSocial' => 'Social media',
        'organicVideo' => 'Video, zoals YouTube',
        'organicShopping' => 'Vergelijkingssites',
        'referral' => 'Links op andere websites',
        'email' => 'E-mail en nieuwsbrief',
        'sms' => 'Sms',
        'affiliate' => 'Partners',
        'paidAds' => 'Advertenties',
        'paidSearch' => 'Advertenties in zoekmachines',
        'paidSocial' => 'Advertenties op social media',
        'paidVideo' => 'Videoadvertenties',
        'paidShopping' => 'Shoppingadvertenties',
    ];

    public function heading(): string
    {
        return 'Hoe bezoekers de site vinden';
    }

    protected function rows(): ?array
    {
        $rows = $this->umami()->metrics($this->websiteId(), $this->period(), 'channel', 10);

        return $rows === null ? null : array_map(fn (array $row) => ['label' => self::CHANNELS[$row['label']] ?? ucfirst($row['label'])] + $row, $rows);
    }
}
