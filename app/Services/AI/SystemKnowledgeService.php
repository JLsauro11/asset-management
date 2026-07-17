<?php

namespace App\Services\AI;

class SystemKnowledgeService
{
    public function __construct(private TextNormalizerService $normalizer) {}

    public function answer(string $message, ?string $topic = null): ?string
    {
        $q = $this->normalizer->normalize($message);
        $q = str_replace(['mag-add', 'i-edit', 'i-delete'], ['mag add', 'edit', 'delete'], $q);

        $resolvedTopic = $this->normalizeTopic($topic) ?? $this->detectTopic($q);
        return $resolvedTopic ? $this->topic($resolvedTopic) : null;
    }

    private function normalizeTopic(?string $topic): ?string
    {
        if (! $topic) return null;

        $topic = str_replace([' ', '-'], '_', strtolower(trim($topic)));
        $aliases = [
            'create_asset' => 'add_asset',
            'add_an_asset' => 'add_asset',
            'asset_status' => 'status',
            'under_maintenance' => 'status',
            'qr_code' => 'qr',
            'employee_management' => 'employee',
        ];

        return $aliases[$topic] ?? $topic;
    }

    private function detectTopic(string $q): ?string
    {
        $topics = [
            'add_asset' => ['mag add ng asset', 'mag add asset', 'add ng asset', 'add asset', 'gumawa ng asset', 'create asset'],
            'edit_asset' => ['edit asset', 'edit ang asset', 'baguhin ang asset'],
            'delete_asset' => ['delete asset', 'burahin ang asset'],
            'asset_code' => ['asset code', 'automatic code', 'paano ginagawa ang code'],
            'qr' => ['qr code', 'print qr', 'scan qr', 'qr'],
            'warranty' => ['warranty tracking', 'expired warranty', 'warranty'],
            'status' => ['under maintenance', 'available', 'assigned', 'defective', 'disposed', 'asset status'],
            'employee' => ['employee module', 'employees module', 'manage employee', 'resigned employee', 'employee resigned', 'nag resign', 'nag-resign'],
            'branch' => ['branch module', 'branches module', 'manage branch'],
            'category' => ['category module', 'categories module', 'manage category'],
            'department' => ['department module', 'departments module'],
            'position' => ['position module', 'positions module'],
            'dashboard' => ['dashboard', 'system summary'],
        ];

        foreach ($topics as $topic => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($q, $needle)) return $topic;
            }
        }

        return null;
    }

    private function topic(string $topic): ?string
    {
        return match ($topic) {
            'add_asset' => 'Para mag-add ng asset: pumunta sa Asset List, pindutin ang Add Asset, piliin ang category at branch, ilagay ang brand, model, serial number, purchase at warranty details, piliin ang employee kung assigned, at pindutin ang Save. Awtomatikong bubuo ang system ng asset code.',
            'edit_asset' => 'Sa Asset List, pindutin ang edit icon sa row ng asset, baguhin ang kailangang detalye, at i-save.',
            'delete_asset' => 'Sa Asset List, pindutin ang delete icon sa asset at kumpirmahin ang deletion. Siguraduhing tama ang record bago ito burahin.',
            'asset_code' => 'Awtomatikong binubuo ang asset code mula sa RS8 prefix, category name, at sunod-sunod na number, halimbawa RS8-LAPTOP-001.',
            'qr' => 'Sa Asset List, pindutin ang QR action ng asset. Maaari mong buksan at i-print ang QR property tag. Kapag na-scan, lalabas ang asset information page.',
            'warranty' => 'Ginagamit ang warranty start at warranty end para malaman kung active, expired, o malapit nang mag-expire ang warranty.',
            'status' => 'Ang Under Maintenance ay nangangahulugang kasalukuyang inaayos o sine-service ang asset at hindi muna ito available para gamitin. Available ay walang kasalukuyang gumagamit; Assigned ay may kasalukuyang active employee; Defective ay may sira; Disposed ay hindi na aktibong ginagamit.',
            'employee' => 'Sa Employees module maaaring mag-add at edit ng employee at i-link siya sa department at position. Kapag minarkahang Resigned, ibinabalik ang kanyang current assets at pinananatili ang assignment history para sa audit.',
            'branch' => 'Sa Branches module maaaring mag-add, edit, at delete ng branch at address. Ginagamit ang branch bilang lokasyon ng assets.',
            'category' => 'Sa Asset Categories module maaaring mag-manage ng category at icon. Ginagamit ang category sa pag-uuri at automatic asset code.',
            'department' => 'Sa Departments module maaaring mag-manage ng departments. Ang bawat employee ay maaaring i-link sa isang department.',
            'position' => 'Sa Positions module maaaring mag-manage ng job positions. Ang bawat employee ay maaaring i-link sa isang position.',
            'dashboard' => 'Ipinapakita ng Dashboard ang summary ng assets, status distribution, at assets per branch.',
            default => null,
        };
    }
}
