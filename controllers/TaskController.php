<?php
namespace app\controllers;

use Yii;
use yii\rest\Controller;
use yii\filters\auth\HttpBearerAuth;
use yii\web\NotFoundHttpException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use app\models\Task;
use app\models\TaskSearch;

class TaskController extends Controller
{
    public function behaviors()
    {
        //$behaviors = parent::behaviors();
        $behaviors['contentNegotiator'] = [
            'class' => \yii\filters\ContentNegotiator::class,
            'formats' => [
                'application/json' => \yii\web\Response::FORMAT_JSON,
            ],
        ];
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
        ];
        return $behaviors;
    }

    // GET /tasks
    public function actionIndex()
    {
        $search = new TaskSearch();
        $provider = $search->search(Yii::$app->request->get());
        
        $models = $provider->getModels();
        $nextCursor = end($models)->id ?? null;
        
        return [
            'items' => $models,
            'next_cursor' => $nextCursor,
            'count' => count($models),
        ];
    }

    // GET /tasks/{id}
    public function actionView($id)
    {
        return $this->findModel($id);
    }

    // POST /tasks
    public function actionCreate()
    {
        $model = new Task();
        $model->load(Yii::$app->request->bodyParams, '');
        if ($model->save()) {
            $this->syncTags($model, Yii::$app->request->getBodyParam('tag_ids') ?? null);
            return $model;
        }
        return ['errors' => $model->errors];
    }

    // PUT /tasks/{id}
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $inputVersion = (int) Yii::$app->request->getBodyParam('version', 0);
        if ($inputVersion && $inputVersion !== (int)$model->version) {
            throw new ConflictHttpException('Version mismatch (optimistic lock).');
        }

        $model->load(Yii::$app->request->bodyParams, '');
        $model->version += 1;
        if ($model->save()) {
            $this->syncTags($model, Yii::$app->request->getBodyParam('tag_ids') ?? null);
            return $model;
        }
        return ['errors' => $model->errors];
    }

    // PATCH /tasks/{id}/toggle-status
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $next = ['pending' => 'in_progress', 'in_progress' => 'completed', 'completed' => 'pending'];
        $model->status = $next[$model->status] ?? 'pending';
        $model->version += 1;
        
        if ($model->save()) {
            return $model; // AuditLogBehavior automatically logs update
        }
        return ['errors' => $model->errors];
    }

    // DELETE /tasks/{id} (soft delete via SoftDeleteBehavior)
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->delete();
        return ['success' => true];
    }

    // PATCH /tasks/{id}/restore
    public function actionRestore($id)
    {
        // include soft-deleted rows by raw query
        $row = Task::findBySql('SELECT * FROM {{%task}} WHERE id=:id', [':id' => $id])->one();
        if (!$row) throw new NotFoundHttpException('Task not found');
        
        if ($row->restore()) {
            return $row;
        }

        return ['errors' => 'Unable to restore task'];
    }

    protected function findModel($id)
    {
        $model = Task::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('Task not found');
        }

        // RBAC example: non-admins can only manage tasks assigned to them (optional)
        if (!Yii::$app->user->can('admin') && $model->assigned_to && $model->assigned_to !== Yii::$app->user->id) {
            throw new \yii\web\ForbiddenHttpException('Not allowed.');
        }

        return $model;
    }

    private function syncTags(Task $task, $tagIds)
    {
        if ($tagIds === null) return;
        // allow array or comma string
        if (!is_array($tagIds)) {
            $tagIds = is_string($tagIds) ? explode(',', $tagIds) : (array)$tagIds;
        }
        $tagIds = array_filter(array_map('intval', $tagIds));
        \Yii::$app->db->createCommand()->delete('{{%task_tag}}', ['task_id' => $task->id])->execute();
        foreach ($tagIds as $tid) {
            \Yii::$app->db->createCommand()->insert('{{%task_tag}}', ['task_id' => $task->id, 'tag_id' => $tid])->execute();
        }
    }
}
