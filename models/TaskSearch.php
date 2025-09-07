<?php
namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;

class TaskSearch extends Model
{
    public $status;
    public $priority;
    public $assigned_to;
    public $due_date_from;
    public $due_date_to;
    public $tags; // comma-separated ids
    public $q; // keyword
    public $limit;
    public $page;
    public $offset;
    public $sort; // e.g. -due_date,title
    public $cursor_id;

    public function rules()
    {
        return [
            [['status','priority','q','sort','tags'], 'string'],
            [['assigned_to','limit','page','offset'], 'integer'],
            [['due_date_from','due_date_to'], 'safe'],
        ];
    }

    public function search($params)
    {
        $query = Task::find()->alias('t')->with(['tags','assignedUser']);

        $this->load($params, '');
        if (!$this->validate()) {
            return new ActiveDataProvider(['query' => $query]);
        }

        if ($this->status) $query->andWhere(['t.status' => $this->status]);
        if ($this->priority) $query->andWhere(['t.priority' => $this->priority]);
        if ($this->assigned_to) $query->andWhere(['t.assigned_to' => $this->assigned_to]);

        if ($this->due_date_from) $query->andWhere(['>=','t.due_date',$this->due_date_from]);
        if ($this->due_date_to) $query->andWhere(['<=','t.due_date',$this->due_date_to]);

        if ($this->tags) {
            $ids = array_filter(array_map('intval', explode(',', $this->tags)));
            if ($ids) {
                $query->joinWith('tags tg')->andWhere(['tg.id' => $ids])->groupBy('t.id');
            }
        }

        if ($this->q) {
            $query->andWhere(new Expression("(t.title LIKE :lq OR t.description LIKE :lq)", [':lq' => "%{$this->q}%"]));
        }

        if ($this->cursor_id) {
            $query->andWhere(['>', 't.id', $this->cursor_id]);
        }

        // sorting
        $sortMap = [
            'created_at' => 't.created_at',
            'due_date' => 't.due_date',
            'priority' => new Expression("FIELD(t.priority,'high','medium','low')"),
            'title' => 't.title',
        ];

        if ($this->sort) {
            $parts = explode(',', $this->sort);
            foreach ($parts as $p) {
                $dir = SORT_ASC;
                $key = $p;
                if (strpos($p, '-') === 0) { $dir = SORT_DESC; $key = substr($p, 1); }
                if (isset($sortMap[$key])) $query->addOrderBy([$sortMap[$key] => $dir]);
            }
        } else {
            $query->orderBy(['t.created_at' => SORT_DESC]);
        }

        $pageSize = $this->limit ?: 20;
        $provider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $pageSize,
                'page' => false,
                //'page' => $this->page ? max(0, $this->page - 1) : null,
            ],
        ]);

        return $provider;
    }
}
