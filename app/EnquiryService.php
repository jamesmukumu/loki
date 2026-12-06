<?php

namespace App;

enum EnquiryService: string
{
    case WebDevelopment = 'web development';
    case MobileDevelopment = 'mobile_app_development';
    case Erp = 'erp_system';
    case Cms = 'cms_system';
    case Pos = 'pos_system';
    case Cloud = 'cloud_computing&hosting';
    case CustomSoftware = 'custom_software';

    public function label(): string
    {
        return match ($this) {
            self::WebDevelopment => 'Web development',
            self::MobileDevelopment => 'Mobile app development',
            self::Erp => 'ERP system',
            self::Cms => 'CMS system',
            self::Pos => 'POS system',
            self::Cloud => 'Cloud computing & hosting',
            self::CustomSoftware => 'Custom software',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $service): array => [
            'value' => $service->value,
            'label' => $service->label(),
        ], self::cases());
    }
}
