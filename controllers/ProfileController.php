<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;

class ProfileController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        $isAdmin = $user->isAdmin();
        
        if ($isAdmin) {
            return $this->render('admin-index', [
                'user' => $user,
                'stats' => [
                    'Пользователей' => \app\models\User::find()->count(),
                    'Велосипедов' => \app\models\Bike::find()->count(),
                    'Заявок' => \app\models\Rental::find()->count(),
                ]
            ]);
        } else {
            $rentalsCount = \app\models\Rental::find()->where(['user_id' => $user->id])->count();
            $activeRentals = \app\models\Rental::find()
                ->where(['user_id' => $user->id])
                ->andWhere(['status_id' => 2])
                ->count();

            return $this->render('user-index', [
                'user' => $user,
                'rentalsCount' => $rentalsCount,
                'activeRentals' => $activeRentals,
            ]);
        }
    }

    public function actionEdit()
    {
        $user = Yii::$app->user->identity;

        if (Yii::$app->request->isPost && $user->load(Yii::$app->request->post())) {
            $user->scenario = 'update';
            
            if ($user->save()) {
                Yii::$app->session->setFlash('success', 'Профиль успешно обновлён!');
                return $this->redirect(['index']);
            } else {
                $errors = [];
                foreach ($user->errors as $attr => $attrErrors) {
                    $errors[] = $attr . ': ' . implode(', ', $attrErrors);
                }
                Yii::$app->session->setFlash('error', 'Ошибка: ' . implode('; ', $errors));
            }
        }

        return $this->render('edit', ['user' => $user]);
    }
}