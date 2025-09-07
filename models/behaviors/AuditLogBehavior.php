<?php
namespace app\models\behaviors;

use Yii;
use yii\base\Behavior;
use yii\db\ActiveRecord;

class AuditLogBehavior extends Behavior
{
    public $entity = 'unknown';

    public function events()
    {
        return [
            ActiveRecord::EVENT_AFTER_INSERT => 'afterInsert',
            ActiveRecord::EVENT_AFTER_UPDATE => 'afterUpdate',
            ActiveRecord::EVENT_AFTER_DELETE => 'afterDelete',
        ];
    }

    protected function writeLog($operation, $changes = null)
    {
        $owner = $this->owner;

        $userId = null;
        if (Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            $userId = Yii::$app->user->id;
        }
        
        Yii::$app->db->createCommand()->insert('{{%task_log}}', [
            'task_id' => $owner->id,
            'user_id' => Yii::$app->user->id ?? null,
            'operation' => $operation,
            'changes' => $changes ? json_encode($changes) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ])->execute();
    }

    public function afterInsert($event)
    {
        $this->writeLog('create', $event->changedAttributes);
    }

    public function afterUpdate($event)
    {
        $this->writeLog('update', $event->changedAttributes);
    }

    public function afterDelete($event)
    {
        $this->writeLog('delete', $event->changedAttributes);
    }
}
