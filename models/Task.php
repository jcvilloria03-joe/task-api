<?php
namespace app\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;
use yii\helpers\ArrayHelper;

class Task extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%task}}';
    }

    public function rules()
    {
        return [
            [['title'], 'required'],
            [['title'], 'string', 'min' => 5, 'max' => 255],
            [['description'], 'string'],
            [['status'], 'in', 'range' => ['pending','in_progress','completed']],
            [['priority'], 'in', 'range' => ['low','medium','high']],
            [['due_date'], 'date', 'format' => 'php:Y-m-d'],
            [['assigned_to'], 'integer'],
            [['metadata'], 'safe'], // JSON stored as text/json column
            [['version'], 'integer'],
            ['assigned_to', 'exist', 'skipOnEmpty' => true, 'targetClass' => User::class, 'targetAttribute' => ['assigned_to' => 'id']],
            ['due_date', 'validateDueDate'],
        ];
    }

    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => new Expression('NOW()'),
            ],
            ['class' => \app\models\behaviors\SoftDeleteBehavior::class, 'deletedAtAttribute' => 'deleted_at'],
            ['class' => \app\models\behaviors\AuditLogBehavior::class, 'entity' => 'task'],
        ];
    }

    public static function find()
    {
        //return parent::find()->alias('t')->andWhere(['{{%task}}.deleted_at' => null]);
        return parent::find()->alias('t')->andWhere(['t.deleted_at' => null]);
    }

    public function validateDueDate($attribute)
    {
        if ($this->$attribute && in_array($this->status, ['pending','in_progress'])) {
            // compare as Y-m-d
            $dueTs = strtotime($this->$attribute . ' 23:59:59');
            if ($dueTs < time()) {
                $this->addError($attribute, 'Due date cannot be in the past for pending/in_progress tasks.');
            }
        }
    }

    //public function optimisticLock()
    //{
    //    return 'version';
    //}

    public function getAssignedUser()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_to']);
    }

    public function getTags()
    {
        return $this->hasMany(Tag::class, ['id' => 'tag_id'])->viaTable('{{%task_tag}}', ['task_id' => 'id']);
    }

    public function fields()
    {
        $fields = parent::fields();
        $fields['tags'] = function () {
            return ArrayHelper::toArray($this->tags, [Tag::class => ['id','name','color']]);
        };
        $fields['assigned_user'] = function () {
            return $this->assignedUser ? ['id'=>$this->assignedUser->id,'name'=>$this->assignedUser->name,'email'=>$this->assignedUser->email] : null;
        };
        return $fields;
    }

    public static function findWithDeleted()
    {
        return parent::find();
    }
}
