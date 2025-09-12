<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Http\Controllers;

use Doctrine\DBAL\Connection;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Log\LoggerInterface;

class AdminController
{
    public function __construct(
        private Connection $db,
        private LoggerInterface $logger
    ) {
    }

    public function dashboard(Request $request, Response $response): Response
    {
        try {
            $stats = $this->getLicenseStats();
            $recent_licenses = $this->getRecentLicenses(10);
            
            $html = $this->renderDashboard($stats, $recent_licenses);
            $response->getBody()->write($html);
            
            return $response->withHeader('Content-Type', 'text/html');
        } catch (\Exception $e) {
            $this->logger->error('Admin dashboard error', ['error' => $e->getMessage()]);
            
            $response->getBody()->write(json_encode([
                'error' => 'Dashboard loading failed',
                'message' => $e->getMessage()
            ]));
            
            return $response
                ->withStatus(500)
                ->withHeader('Content-Type', 'application/json');
        }
    }

    private function getLicenseStats(): array
    {
        $stats = $this->db->fetchAssociative("
            SELECT 
                COUNT(*) as total_licenses,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_licenses,
                SUM(CASE WHEN status = 'revoked' THEN 1 ELSE 0 END) as revoked_licenses,
                SUM(CASE WHEN expires_at > NOW() THEN 1 ELSE 0 END) as valid_licenses,
                SUM(CASE WHEN expires_at <= NOW() THEN 1 ELSE 0 END) as expired_licenses
            FROM licenses
        ");

        $plan_stats = $this->db->fetchAllAssociative("
            SELECT 
                plan,
                COUNT(*) as count,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active
            FROM licenses 
            GROUP BY plan
            ORDER BY count DESC
        ");

        return [
            'overview' => $stats,
            'by_plan' => $plan_stats
        ];
    }

    private function getRecentLicenses(int $limit): array
    {
        return $this->db->fetchAllAssociative("
            SELECT 
                CONCAT(SUBSTRING(`key`, 1, 4), '-****-****-', SUBSTRING(`key`, -4)) as masked_key,
                plan,
                customer_email,
                status,
                expires_at,
                created_at,
                order_id
            FROM licenses 
            ORDER BY created_at DESC 
            LIMIT ?
        ", [$limit]);
    }

    private function renderDashboard(array $stats, array $recent_licenses): string
    {
        $overview = $stats['overview'];
        $plan_stats = $stats['by_plan'];
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <title>Widerrufsrecht API - Admin Dashboard</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2.5em; font-weight: bold; color: #2c3e50; }
        .stat-label { font-size: 0.9em; color: #7f8c8d; text-transform: uppercase; }
        .section { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        th { background: #f8f9fa; font-weight: 600; }
        .status-active { color: #27ae60; font-weight: bold; }
        .status-revoked { color: #e74c3c; font-weight: bold; }
        .plan-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.8em; font-weight: bold; }
        .plan-single { background: #e8f5e8; color: #2d5a2d; }
        .plan-five { background: #e8f4ff; color: #1e3a5f; }
        .plan-unlimited { background: #fff3e0; color: #e65100; }
        .plan-developer { background: #f3e5f5; color: #6a1b6a; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 Widerrufsrecht API - License Dashboard</h1>
            <p>Übersicht über alle verkauften Lizenzen</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">' . number_format($overview['total_licenses']) . '</div>
                <div class="stat-label">Gesamt Lizenzen</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #27ae60;">' . number_format($overview['active_licenses']) . '</div>
                <div class="stat-label">Aktive Lizenzen</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #3498db;">' . number_format($overview['valid_licenses']) . '</div>
                <div class="stat-label">Gültige Lizenzen</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #e74c3c;">' . number_format($overview['expired_licenses']) . '</div>
                <div class="stat-label">Abgelaufene Lizenzen</div>
            </div>
        </div>

        <div class="section">
            <h2>📊 Verteilung nach Plänen</h2>
            <table>
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Gesamt</th>
                        <th>Aktiv</th>
                        <th>Anteil</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($plan_stats as $plan) {
            $percentage = round(($plan['count'] / $overview['total_licenses']) * 100, 1);
            $plan_class = 'plan-' . strtolower($plan['plan']);
            
            $html .= '<tr>
                        <td><span class="plan-badge ' . $plan_class . '">' . ucfirst($plan['plan']) . '</span></td>
                        <td>' . number_format($plan['count']) . '</td>
                        <td>' . number_format($plan['active']) . '</td>
                        <td>' . $percentage . '%</td>
                      </tr>';
        }
        
        $html .= '</tbody></table></div>

        <div class="section">
            <h2>🕒 Neueste Lizenzen</h2>
            <table>
                <thead>
                    <tr>
                        <th>Lizenzschlüssel</th>
                        <th>Plan</th>
                        <th>E-Mail</th>
                        <th>Status</th>
                        <th>Läuft ab</th>
                        <th>Erstellt</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($recent_licenses as $license) {
            $status_class = $license['status'] === 'active' ? 'status-active' : 'status-revoked';
            $plan_class = 'plan-' . strtolower($license['plan']);
            
            $html .= '<tr>
                        <td><code>' . $license['masked_key'] . '</code></td>
                        <td><span class="plan-badge ' . $plan_class . '">' . ucfirst($license['plan']) . '</span></td>
                        <td>' . htmlspecialchars(substr($license['customer_email'], 0, 3) . '***@' . substr(strchr($license['customer_email'], '@'), 1)) . '</td>
                        <td><span class="' . $status_class . '">' . ucfirst($license['status']) . '</span></td>
                        <td>' . date('d.m.Y', strtotime($license['expires_at'])) . '</td>
                        <td>' . date('d.m.Y H:i', strtotime($license['created_at'])) . '</td>
                      </tr>';
        }
        
        $html .= '</tbody></table></div>
    </div>
</body>
</html>';
        
        return $html;
    }
}