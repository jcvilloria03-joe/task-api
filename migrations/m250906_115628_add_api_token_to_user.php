<?php

use yii\db\Migration;

class m250906_115628_add_api_token_to_user extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%user}}', 'api_token', $this->string(255)->unique()->after('role'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%user}}', 'api_token');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250906_115628_add_api_token_to_user cannot be reverted.\n";

        return false;
    }
    */
}
