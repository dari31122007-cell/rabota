<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;

class AdminController extends Controller
{
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $user = Yii::$app->user->identity;

        if (!$user || !$user->isAdmin()) {
            Yii::$app->session->setFlash('error', 'У вас нет доступа к административной панели.');
            return $this->redirect(['/site/index']);
        }

        return true;
    }

    public function actionIndex()
    {
        // Собираем статистику для дашборда
        $stats = [
            'users' => \app\models\User::find()->count(),
            'bikes' => \app\models\Bike::find()->count(),
            'rentals' => \app\models\Rental::find()->count(),
            'activeRentals' => \app\models\Rental::find()
                ->where(['status_id' => 2])
                ->count(),
        ];

        // Последние 5 заявок
        $recentRentals = \app\models\Rental::find()
            ->with(['user', 'bike', 'status'])
            ->orderBy(['id' => SORT_DESC])
            ->limit(5)
            ->all();

        return $this->render('index', [
            'stats' => $stats,
            'recentRentals' => $recentRentals,
        ]);
    }
}