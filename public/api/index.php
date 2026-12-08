<?php
declare(strict_types=1);

// Simple PSR-4 autoloader for App\*
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $rel = str_replace('\\', '/', substr($class, 4));
    $file = dirname(__DIR__, 2) . '/app/' . $rel . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use App\Controllers\AdminCmsController;
use App\Controllers\AiController;
use App\Controllers\AnalyticsController;
use App\Controllers\AuthController;
use App\Controllers\BioNPlusController;
use App\Controllers\FieldController;
use App\Controllers\FieldOpsController;
use App\Controllers\ImpactController;
use App\Controllers\PublicController;
use App\Controllers\RcbdController;
use App\Controllers\TrainingController;
use App\Core\Response;

Response::sendCorsHeaders();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

    // Resolve route from ?route=/v1/... OR REQUEST_URI (/api/v1/...)
    $route = '';
    if (!empty($_GET['route'])) {
        $route = (string) $_GET['route'];
    } else {
        $uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        if (preg_match('#(/v1/.*)$#', $uriPath, $m)) {
            $route = $m[1];
        } else {
            $route = $uriPath;
        }
    }

    $route = '/' . trim($route, '/');
    if (str_starts_with($route, '/api/v1')) {
        $route = substr($route, 4);
    }

    // 1. Health & Public Endpoints
    if ($route === '/v1/health' && $method === 'GET') {
        Response::ok(['status' => 'healthy', 'service' => 'AcadServ2027 API v1']);
    }
    if ($route === '/v1/public/overview' && $method === 'GET') {
        PublicController::overview();
    }
    if ($route === '/v1/public/team' && $method === 'GET') {
        PublicController::team();
    }
    if ($route === '/v1/public/register' && $method === 'POST') {
        PublicController::register();
    }

    // 2. Auth Endpoints
    if ($route === '/v1/auth/pin-login' && $method === 'POST') {
        AuthController::pinLogin();
    }
    if ($route === '/v1/auth/me' && $method === 'GET') {
        AuthController::me();
    }

    // 3. AI Nutrient Recommendation
    if ($route === '/v1/ai/recommend' && $method === 'POST') {
        AiController::recommend();
    }

    // 4. Farmer & Social Engineer Field Endpoints
    if ($route === '/v1/farmer/fertilizer-logs') {
        if ($method === 'GET') {
            FieldController::listFertilizerLogs();
        }
        if ($method === 'POST') {
            FieldController::createFertilizerLog();
        }
    }
    if ($route === '/v1/social-engineer/records') {
        if ($method === 'GET') {
            FieldController::listSocialEngineerRecords();
        }
        if ($method === 'POST') {
            FieldController::createSocialEngineerRecord();
        }
    }

    // 5. Sprint 2: Bio-NPlus Lab & Enterprise QC + Distributions
    if ($route === '/v1/bionplus/batches') {
        if ($method === 'GET') {
            BioNPlusController::listBatches();
        }
        if ($method === 'POST') {
            BioNPlusController::createBatch();
        }
    }
    if ($route === '/v1/bionplus/qc-tests' && $method === 'POST') {
        BioNPlusController::createQcTest();
    }
    if ($route === '/v1/bionplus/distributions') {
        if ($method === 'GET') {
            BioNPlusController::listDistributions();
        }
        if ($method === 'POST') {
            BioNPlusController::createDistribution();
        }
    }

    // 6. Sprint 2: Field Events & GPS/QR Check-in
    if ($route === '/v1/field/events') {
        if ($method === 'GET') {
            FieldOpsController::listEvents();
        }
        if ($method === 'POST') {
            FieldOpsController::createEvent();
        }
    }
    if ($route === '/v1/field/checkins') {
        if ($method === 'GET') {
            FieldOpsController::listCheckins();
        }
        if ($method === 'POST') {
            FieldOpsController::createCheckin();
        }
    }

    // 7. Sprint 2: Dynamic Survey Builder & Submissions
    if ($route === '/v1/forms/templates') {
        if ($method === 'GET') {
            FieldOpsController::listFormTemplates();
        }
        if ($method === 'POST') {
            FieldOpsController::createFormTemplate();
        }
    }
    if (preg_match('#^/v1/forms/templates/([0-9]+)$#', $route, $m) && $method === 'DELETE') {
        FieldOpsController::deleteFormTemplate((int) $m[1]);
    }
    if ($route === '/v1/forms/submissions') {
        if ($method === 'GET') {
            FieldOpsController::listFormSubmissions();
        }
        if ($method === 'POST') {
            FieldOpsController::createFormSubmission();
        }
    }

    // 8. Sprint 3: RCBD Field Trials & Combined ANOVA/DMRT Engine
    if ($route === '/v1/rcbd/trials' && $method === 'GET') {
        RcbdController::listTrials();
    }
    if ($route === '/v1/rcbd/measurements') {
        if ($method === 'GET') {
            RcbdController::listMeasurements();
        }
        if ($method === 'POST') {
            RcbdController::createMeasurement();
        }
    }
    if ($route === '/v1/rcbd/analyze' && $method === 'POST') {
        RcbdController::analyze();
    }
    if ($route === '/v1/rcbd/anova-history' && $method === 'GET') {
        RcbdController::anovaHistory();
    }

    // 9. Sprint 4: Training LMS, 10-Item BCG Quiz & Paired t-test / Hake <g>
    if ($route === '/v1/training/cohorts' && $method === 'GET') {
        TrainingController::listCohorts();
    }
    if ($route === '/v1/training/enrollments') {
        if ($method === 'GET') {
            TrainingController::listEnrollments();
        }
        if ($method === 'POST') {
            TrainingController::createEnrollment();
        }
    }
    if ($route === '/v1/training/quiz' && $method === 'GET') {
        TrainingController::getQuiz();
    }
    if ($route === '/v1/training/assess' && $method === 'POST') {
        TrainingController::submitAssessment();
    }
    if ($route === '/v1/training/analyze' && $method === 'POST') {
        TrainingController::analyzePrePost();
    }

    // 10. Sprint 5: Executive Impact Cockpit (GVH >=15%, Live-Budget SROI >=1.5x, IPCC Carbon, PDPA Masked)
    if ($route === '/v1/impact/overview' && $method === 'GET') {
        ImpactController::overview();
    }
    if ($route === '/v1/impact/gvh') {
        if ($method === 'GET') {
            ImpactController::listGvh();
        }
        if ($method === 'POST') {
            ImpactController::createGvh();
        }
    }
    if ($route === '/v1/impact/sroi') {
        if ($method === 'GET') {
            ImpactController::listSroi();
        }
        if ($method === 'POST') {
            ImpactController::createSroi();
        }
    }

    // 11. Analytics & CSV Export
    if ($route === '/v1/analytics/summary' && $method === 'GET') {
        AnalyticsController::summary();
    }

    // 6. Admin CMS Special Endpoint: LEQs Team Sync
    if ($route === '/v1/admin/team/import-leqs' && $method === 'POST') {
        AdminCmsController::importLeqs();
    }

    // 7. Admin CMS Generic Resource CRUD + Soft-Delete
    if (preg_match('#^/v1/admin/([a-z0-9\-]+)(?:/([0-9]+))?$#', $route, $m)) {
        $resource = $m[1];
        $id = $m[2] ?? null;
        AdminCmsController::handle($resource, $method, $id);
    }

    Response::error("ไม่พบเส้นทาง API ที่ร้องขอ: {$method} {$route}", 404);
} catch (\Throwable $e) {
    error_log('[AcadServ2027 API Error] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $msg = \App\Core\Config::isProduction()
        ? 'เกิดข้อผิดพลาดภายในระบบ กรุณาลองใหม่อีกครั้งหรือติดต่อผู้ดูแลระบบ'
        : ('เกิดข้อผิดพลาดภายในระบบ: ' . $e->getMessage());
    Response::error($msg, 500);
}
