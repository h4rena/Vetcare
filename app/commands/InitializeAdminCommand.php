<?php

declare(strict_types=1);

namespace App\Command;

use App\Model\AuthModel;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Env;
use flight\commands\AbstractBaseCommand;

final class InitializeAdminCommand extends AbstractBaseCommand
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config)
    {
        parent::__construct('admin:initialize', 'Promote an existing account to the first administrator', $config);
        $this->argument('<email>', 'Email address of the existing account to promote');
    }

    public function execute(string $email): int
    {
        $email = trim($email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->io()->error('Enter a valid email address.', true);
            return 1;
        }

        $projectRoot = getcwd();
        if ($projectRoot === false) {
            $this->io()->error('Unable to determine project root.', true);
            return 1;
        }

        try {
            Env::load($projectRoot . DIRECTORY_SEPARATOR . '.env');
            $ds = DIRECTORY_SEPARATOR;
            $fileConfig = require $projectRoot . DIRECTORY_SEPARATOR . 'app'
                . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
            if (!is_array($fileConfig)) {
                throw new \RuntimeException('app/config/config.php must return an array.');
            }
            $config = new Config(Config::mergeEnv($fileConfig, $_ENV));
            $db = DatabaseFactory::create($config);
            $result = (new AuthModel($db))->bootstrapFirstAdmin($email);
        } catch (\Throwable $exception) {
            $this->io()->error($exception->getMessage(), true);
            return 1;
        }

        if ($result === 'updated') {
            $this->io()->ok('The existing account is now the first administrator.', true);
            return 0;
        }
        if ($result === 'admin_exists') {
            $this->io()->error('An administrator already exists. Assign roles from /utilisateurs.', true);
        } elseif ($result === 'not_found') {
            $this->io()->error('No existing account matches that email. Register it first.', true);
        } else {
            $this->io()->error('The admin role is missing from the role table.', true);
        }

        return 1;
    }
}
