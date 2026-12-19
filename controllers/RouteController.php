<?php

namespace app\controllers;

use Yii;
use app\models\Route;
use app\models\RouteSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\web\UploadedFile;

class RouteController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new RouteSearch();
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
        if (!Yii::$app->user->identity || !Yii::$app->user->identity->isAdmin()) {
            throw new ForbiddenHttpException('У вас нет прав для добавления маршрутов.');
        }

        $model = new Route();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                $model->imageFile = UploadedFile::getInstance($model, 'imageFile');
                
                if ($model->imageFile && !$model->upload()) {
                    Yii::$app->session->setFlash('error', 'Ошибка при загрузке изображения.');
                    return $this->refresh();
                }

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', 'Маршрут успешно добавлен!');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        if (!Yii::$app->user->identity || !Yii::$app->user->identity->isAdmin()) {
            throw new ForbiddenHttpException('У вас нет прав для редактирования маршрутов.');
        }

        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->imageFile = UploadedFile::getInstance($model, 'imageFile');
            
            if ($model->imageFile) {
                $oldImage = $model->getOldAttribute('image');
                if ($model->upload()) {
                    if ($oldImage) {
                        $oldPath = Yii::getAlias('@webroot' . $oldImage);
                        if (file_exists($oldPath)) {
                            unlink($oldPath);
                        }
                    }
                } else {
                    Yii::$app->session->setFlash('error', 'Ошибка при загрузке изображения.');
                    return $this->refresh();
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Маршрут успешно обновлён!');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id)
    {
        if (!Yii::$app->user->identity || !Yii::$app->user->identity->isAdmin()) {
            throw new ForbiddenHttpException('У вас нет прав для удаления маршрутов.');
        }

        $model = $this->findModel($id);
        
        $imagePath = Yii::getAlias('@webroot' . $model->image);
        if ($model->image && file_exists($imagePath)) {
            unlink($imagePath);
        }

        $model->delete();
        Yii::$app->session->setFlash('success', 'Маршрут удалён.');

        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = Route::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Маршрут не найден.');
    }
}