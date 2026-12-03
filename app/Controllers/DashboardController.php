<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AdminMiddleware;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\DashboardModel;

final class DashboardController extends Controller
{
    public function __construct(
        private DashboardModel $dashboardModel,
        private AdminMiddleware $middleware
    ) {
    }

    public function index(): void
    {
        if (!$this->middleware->check()) {
            $this->redirect('login');
        }

        $this->render('dashboard/index', [
            'summary' => $this->dashboardModel->getSummary(),
            'user' => $_SESSION['auth'],
            'csrfToken' => Csrf::token(),
        ]);
    }
}
