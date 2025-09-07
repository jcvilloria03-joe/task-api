<?php

use yii\db\Migration;

class m250906_132847_add_deleted_at_to_task_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%task}}', 'deleted_at', $this->dateTime()->null()->after('version'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%task}}', 'deleted_at');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250906_132847_add_deleted_at_to_task_table cannot be reverted.\n";

        return false;
    }
    */
}
