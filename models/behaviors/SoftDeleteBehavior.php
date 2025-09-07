<?php
namespace app\models\behaviors;

use yii\base\Behavior;
use yii\db\ActiveRecord;
use yii\db\Expression;

class SoftDeleteBehavior extends Behavior
{
    public $deletedAtAttribute = 'deleted_at';

    public function events()
    {
        return [
            ActiveRecord::EVENT_BEFORE_DELETE => 'softDelete',
        ];
    }

    public function softDelete($event)
    {
        $event->isValid = false; // prevent hard delete
        $this->softDeleteNow();  // reuse logic
    }

    public function softDeleteNow()
    {
        $owner = $this->owner;
        $attr = $this->deletedAtAttribute;

        $rows = $owner::updateAll(
            [
                $attr => date('Y-m-d H:i:s'),
                'version' => new Expression('version + 1'),
            ],
            ['id' => $owner->id, $attr => null] // only if not already deleted
        );

        if ($rows) {
            $owner->refresh();
            return true;
        }
        return false;
    }

    public function restore()
    {
        $owner = $this->owner;
        $attr = $this->deletedAtAttribute;

        // Force update regardless of defaultScope
        $rows = $owner::updateAll(
            [
                $attr => null,
                'version' => new Expression('version + 1'),
            ],
            ['id' => $owner->id]
        );

        if ($rows) {
            // Reload the instance from DB (bypass defaultScope)
            $fresh = $owner::find()
                ->where(['id' => $owner->id])
                ->limit(1)
                ->one();

            if ($fresh) {
                $owner->setAttributes($fresh->getAttributes(), false);
                return true;
            }
        }

        return false;
    }

    public function getIsDeleted()
    {
        $attr = $this->deletedAtAttribute;
        return $this->owner->$attr !== null;
    }
}
