<?php

namespace app\controllers;

use Yii;
use app\models\Bike;
use app\models\BikeSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException; // ← ДОБАВЛЕНО
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\UploadedFile;

class BikeController extends Controller
{
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new BikeSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    public function actionCreate()
    {
        $model = new Bike();

        if (!Yii::$app->user->identity->isAdmin()) {
            $model->status_id = 1;
            $model->type_id = 2;
        }

        if ($model->load(Yii::$app->request->post())) {
            $uploadedFile = UploadedFile::getInstance($model, 'imageFile');
            
            if ($uploadedFile instanceof UploadedFile) {
                $fileName = uniqid('bike_') . '.' . $uploadedFile->extension;
                $uploadPath = Yii::getAlias('@webroot/images/');
                
                if (!is_dir($uploadPath)) {
                    mkdir($uploadPath, 0777, true);
                }
                
                if ($uploadedFile->saveAs($uploadPath . $fileName)) {
                    $model->image = '/images/' . $fileName;
                } else {
                    Yii::$app->session->setFlash('error', 'Ошибка при сохранении файла.');
                    return $this->refresh();
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Велосипед успешно добавлен!');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'types' => ArrayHelper::map(\app\models\BikeType::find()->all(), 'id', 'type'),
            'statuses' => ArrayHelper::map(\app\models\BikeStatus::find()->all(), 'id', 'status'),
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
            'types' => ArrayHelper::map(\app\models\BikeType::find()->all(), 'id', 'type'),
            'statuses' => ArrayHelper::map(\app\models\BikeStatus::find()->all(), 'id', 'status'),
        ]);
    }

    /**
     * Deletes an existing Bike model.
     * Only admins can delete bikes.
     */
    public function actionDelete($id)
    {
        // ПРОВЕРКА ПРАВ ДОСТУПА
        if (!Yii::$app->user->identity || !Yii::$app->user->identity->isAdmin()) {
            throw new ForbiddenHttpException('У вас нет прав для удаления велосипедов.');
        }

        $model = $this->findModel($id);
        
        // Проверка на активные аренды (чтобы не удалить байк, который кто-то катает)
        $activeRentals = \app\models\Rental::find()
            ->where(['bike_id' => $id])
            ->andWhere(['status_id' => 2]) // ID статуса "В аренде"
            ->count();
            
        if ($activeRentals > 0) {
            Yii::$app->session->setFlash('error', 'Нельзя удалить велосипед, который сейчас находится в аренде!');
            return $this->redirect(['view', 'id' => $id]);
        }

        $model->delete();
        Yii::$app->session->setFlash('success', 'Велосипед успешно удален.');

        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = Bike::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('The requested page does not exist.');
    }
}