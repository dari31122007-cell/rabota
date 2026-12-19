<?php

namespace app\controllers;

use Yii;
use app\models\Rental;
use app\models\RentalSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use app\models\Bike;
use app\models\RentalStatus;
use app\models\User;
use yii\web\ForbiddenHttpException;

// ... остальные use

/**
 * RentalController implements the CRUD actions for Rental model.
 */
class RentalController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'], // только авторизованные
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all Rental models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new RentalSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Rental model.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Rental model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
{
    $model = new Rental();

    if (!Yii::$app->user->isGuest) {
        $model->user_id = Yii::$app->user->id;
    }

    if (Yii::$app->request->get('bike_id')) {
        $model->bike_id = Yii::$app->request->get('bike_id');
    }

    if ($this->request->isPost) {
        if ($model->load($this->request->post()) && $model->save()) {
            
            // Меняем статус велосипеда на "В аренде"
            if ($model->bike_id) {
                $bike = Bike::findOne($model->bike_id);
                if ($bike) {
                    $bike->status_id = 2;
                    $bike->save(false);
                }
            }

            Yii::$app->session->setFlash('success', 'Заявка на аренду успешно создана!');
            return $this->redirect(['view', 'id' => $model->id]);
        }
    } else {
        $model->loadDefaultValues();
    }

    return $this->render('create', [
        'model' => $model,
        'bikes' => ArrayHelper::map(Bike::find()->all(), 'id', 'name'),
        'statuses' => ArrayHelper::map(RentalStatus::find()->all(), 'id', 'status'),
        'users' => ArrayHelper::map(User::find()->all(), 'id', 'email'), // ← ДОБАВИТЬ
    ]);
}

    /**
     * Updates an existing Rental model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     * @throws ForbiddenHttpException if user is not owner and not admin
     */
    public function actionUpdate($id)
{
    $model = $this->findModel($id);

    // Проверка прав: админ или владелец заявки
    if (!Yii::$app->user->identity->isAdmin() && $model->user_id != Yii::$app->user->id) {
        throw new ForbiddenHttpException('Вы не можете редактировать чужую заявку.');
    }

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
        Yii::$app->session->setFlash('success', 'Заявка успешно обновлена!');
        return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('update', [
        'model' => $model,
        'bikes' => ArrayHelper::map(Bike::find()->all(), 'id', 'name'),
        'statuses' => ArrayHelper::map(RentalStatus::find()->all(), 'id', 'status'),
        'users' => ArrayHelper::map(User::find()->all(), 'id', 'email'), // ← ДОБАВИТЬ
    ]);
}

    /**
     * Deletes an existing Rental model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     * @throws ForbiddenHttpException if user is not owner and not admin
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        // Проверка прав: админ или владелец заявки
        if (!\Yii::$app->user->identity->isAdmin() && $model->user_id != \Yii::$app->user->id) {
            throw new ForbiddenHttpException('Вы не можете удалять чужие заявки.');
        }

        $model->delete();
        \Yii::$app->session->setFlash('success', 'Заявка удалена.');

        return $this->redirect(['index']);
    }

    /**
     * Finds the Rental model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Rental the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Rental::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}