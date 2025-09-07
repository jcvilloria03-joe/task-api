<?php
namespace tests\api;

use \ApiTester;
use app\models\User;
use app\models\Task;
use PHPUnit\Framework\Assert;

class TaskControllerCest
{
    private $token;

    public function _before(ApiTester $I)
    {
        // ensure we have a user with api_token for testing
        $user = User::findOne(1);
        if (!$user) {
            $user = new User([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'role' => 'admin',
                'api_token' => 'test-token',
            ]);
            $user->save(false);
        } elseif (!$user->api_token) {
            $user->api_token = 'test-token';
            $user->save(false, ['api_token']);
        }

        $this->token = $user->api_token;
    }

    public function createAndViewTask(ApiTester $I)
    {
        // create task
        $task = [
            'title' => 'API Test Task',
            'status' => 'pending',
            'priority' => 'high',
        ];

        $I->haveHttpHeader('Authorization', 'Bearer ' . $this->token);
        $I->sendPost('/tasks', $task);
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['title' => 'API Test Task']);
        $id = $I->grabDataFromResponseByJsonPath('$.id')[0];

        // view task
        $I->haveHttpHeader('Authorization', 'Bearer ' . $this->token);
        $I->sendGet("/tasks/{$id}");
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['title' => 'API Test Task']);
    }

    public function filteringAndPagination(ApiTester $I)
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . $this->token);
        $I->sendGet('/tasks', ['status' => 'pending', 'limit' => 5]);
        $I->seeResponseCodeIs(200);
        $items = $I->grabDataFromResponseByJsonPath('$.items')[0];
        //$I->assertLessThanOrEqual(5, count($items));
        Assert::assertLessThanOrEqual(5, count($items));
    }

    public function softDeleteAndRestore(ApiTester $I)
    {
        // grab a task (or create one if none exists)
        $task = Task::find()->one();
        if (!$task) {
            $task = new Task([
                'title' => 'Temp Task',
                'status' => 'pending',
                'priority' => 'low',
            ]);
            $task->save(false);
        }

        $I->haveHttpHeader('Authorization', 'Bearer ' . $this->token);

        // delete task
        $I->sendDelete("/tasks/{$task->id}");
        $I->seeResponseCodeIs(200);

        // check deleted_at is set
        $deletedTask = Task::findWithDeleted()->where(['id' => $task->id])->one();
        //$I->assertNotNull($deletedTask->deleted_at, 'deleted_at should be set');
        Assert::assertNotNull($deletedTask->deleted_at, 'deleted_at should be set');

        // restore task
        $I->sendPatch("/tasks/{$task->id}/restore");
        $I->seeResponseCodeIs(200);

        // check deleted_at is null
        $restoredTask = Task::findOne($task->id);
        //$I->assertNull($restoredTask->deleted_at, 'deleted_at should be null after restore');
        Assert::assertNull($restoredTask->deleted_at, 'deleted_at should be null after restore');
    }
}