<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261227083712 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE division (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, format VARCHAR(255) NOT NULL, qualifiers_per_group INT NOT NULL, bracket_size INT NOT NULL, tournament_id INT NOT NULL, UNIQUE INDEX uniq_division_name_tournament (tournament_id, name), INDEX IDX_1017471433D1A3E7 (tournament_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE match_set (id INT AUTO_INCREMENT NOT NULL, set_number INT NOT NULL, player1_games INT NOT NULL, player2_games INT NOT NULL, is_super_tie_break TINYINT NOT NULL, match_id INT NOT NULL, INDEX IDX_E25A84022ABEACD6 (match_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE payment (id INT AUTO_INCREMENT NOT NULL, amount INT NOT NULL, method VARCHAR(20) NOT NULL, paid_at DATETIME NOT NULL, registration_id INT NOT NULL, INDEX IDX_6D28840D833D8F43 (registration_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE player (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, phone VARCHAR(30) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE prize_payout (id INT AUTO_INCREMENT NOT NULL, position INT NOT NULL, percentage INT NOT NULL, amount INT NOT NULL, paid TINYINT NOT NULL, tournament_id INT NOT NULL, player_id INT DEFAULT NULL, UNIQUE INDEX uniq_prize_position_tournament (tournament_id, position), INDEX IDX_3D4F57833D1A3E7 (tournament_id), INDEX IDX_3D4F57899E6F5DF (player_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE registration (id INT AUTO_INCREMENT NOT NULL, paid TINYINT NOT NULL, matches_played_before_deadline INT NOT NULL, is_disqualified TINYINT NOT NULL, tournament_id INT NOT NULL, player_id INT NOT NULL, group_id INT DEFAULT NULL, UNIQUE INDEX uniq_registration_tournament_player (tournament_id, player_id), INDEX IDX_62A8A7A733D1A3E7 (tournament_id), INDEX IDX_62A8A7A799E6F5DF (player_id), INDEX IDX_62A8A7A7FE54D947 (group_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tennis_match (id INT AUTO_INCREMENT NOT NULL, phase VARCHAR(255) NOT NULL, round_label VARCHAR(60) DEFAULT NULL, status VARCHAR(255) NOT NULL, decided_by_super_tie_break TINYINT NOT NULL, player1_points INT DEFAULT NULL, player2_points INT DEFAULT NULL, played_at DATETIME DEFAULT NULL, scheduled_from DATE DEFAULT NULL, scheduled_to DATE DEFAULT NULL, notes LONGTEXT DEFAULT NULL, next_match_slot INT DEFAULT NULL, loser_next_match_slot INT DEFAULT NULL, tournament_id INT NOT NULL, division_id INT NOT NULL, group_id INT DEFAULT NULL, player1_id INT DEFAULT NULL, player2_id INT DEFAULT NULL, winner_id INT DEFAULT NULL, next_match_id INT DEFAULT NULL, loser_next_match_id INT DEFAULT NULL, INDEX IDX_7510D17733D1A3E7 (tournament_id), INDEX IDX_7510D17741859289 (division_id), INDEX IDX_7510D177FE54D947 (group_id), INDEX IDX_7510D177C0990423 (player1_id), INDEX IDX_7510D177D22CABCD (player2_id), INDEX IDX_7510D1775DFCD4B8 (winner_id), INDEX IDX_7510D17712A4E038 (next_match_id), INDEX IDX_7510D177F65A5886 (loser_next_match_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tournament (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, entry_fee_amount INT NOT NULL, group_stage_start DATE NOT NULL, group_stage_end DATE NOT NULL, knockout_start DATE NOT NULL, knockout_end DATE NOT NULL, min_matches_deadline DATE NOT NULL, min_matches_required INT NOT NULL, prize_percentages JSON NOT NULL, scoring_rule JSON DEFAULT NULL, scoring_effective_from DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tournament_group (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, code VARCHAR(8) NOT NULL, qualifiers_count INT NOT NULL, division_id INT NOT NULL, UNIQUE INDEX uniq_group_code_division (division_id, code), INDEX IDX_AC96D4DC41859289 (division_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX uniq_user_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE division ADD CONSTRAINT FK_1017471433D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE match_set ADD CONSTRAINT FK_E25A84022ABEACD6 FOREIGN KEY (match_id) REFERENCES tennis_match (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment ADD CONSTRAINT FK_6D28840D833D8F43 FOREIGN KEY (registration_id) REFERENCES registration (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE prize_payout ADD CONSTRAINT FK_3D4F57833D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE prize_payout ADD CONSTRAINT FK_3D4F57899E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE registration ADD CONSTRAINT FK_62A8A7A733D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE registration ADD CONSTRAINT FK_62A8A7A799E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE registration ADD CONSTRAINT FK_62A8A7A7FE54D947 FOREIGN KEY (group_id) REFERENCES tournament_group (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tennis_match ADD CONSTRAINT FK_7510D17733D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournament (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tennis_match ADD CONSTRAINT FK_7510D17741859289 FOREIGN KEY (division_id) REFERENCES division (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tennis_match ADD CONSTRAINT FK_7510D177FE54D947 FOREIGN KEY (group_id) REFERENCES tournament_group (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tennis_match ADD CONSTRAINT FK_7510D177C0990423 FOREIGN KEY (player1_id) REFERENCES player (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tennis_match ADD CONSTRAINT FK_7510D177D22CABCD FOREIGN KEY (player2_id) REFERENCES player (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tennis_match ADD CONSTRAINT FK_7510D1775DFCD4B8 FOREIGN KEY (winner_id) REFERENCES player (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tennis_match ADD CONSTRAINT FK_7510D17712A4E038 FOREIGN KEY (next_match_id) REFERENCES tennis_match (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tennis_match ADD CONSTRAINT FK_7510D177F65A5886 FOREIGN KEY (loser_next_match_id) REFERENCES tennis_match (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tournament_group ADD CONSTRAINT FK_AC96D4DC41859289 FOREIGN KEY (division_id) REFERENCES division (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE division DROP FOREIGN KEY FK_1017471433D1A3E7');
        $this->addSql('ALTER TABLE match_set DROP FOREIGN KEY FK_E25A84022ABEACD6');
        $this->addSql('ALTER TABLE payment DROP FOREIGN KEY FK_6D28840D833D8F43');
        $this->addSql('ALTER TABLE prize_payout DROP FOREIGN KEY FK_3D4F57833D1A3E7');
        $this->addSql('ALTER TABLE prize_payout DROP FOREIGN KEY FK_3D4F57899E6F5DF');
        $this->addSql('ALTER TABLE registration DROP FOREIGN KEY FK_62A8A7A733D1A3E7');
        $this->addSql('ALTER TABLE registration DROP FOREIGN KEY FK_62A8A7A799E6F5DF');
        $this->addSql('ALTER TABLE registration DROP FOREIGN KEY FK_62A8A7A7FE54D947');
        $this->addSql('ALTER TABLE tennis_match DROP FOREIGN KEY FK_7510D17733D1A3E7');
        $this->addSql('ALTER TABLE tennis_match DROP FOREIGN KEY FK_7510D17741859289');
        $this->addSql('ALTER TABLE tennis_match DROP FOREIGN KEY FK_7510D177FE54D947');
        $this->addSql('ALTER TABLE tennis_match DROP FOREIGN KEY FK_7510D177C0990423');
        $this->addSql('ALTER TABLE tennis_match DROP FOREIGN KEY FK_7510D177D22CABCD');
        $this->addSql('ALTER TABLE tennis_match DROP FOREIGN KEY FK_7510D1775DFCD4B8');
        $this->addSql('ALTER TABLE tennis_match DROP FOREIGN KEY FK_7510D17712A4E038');
        $this->addSql('ALTER TABLE tennis_match DROP FOREIGN KEY FK_7510D177F65A5886');
        $this->addSql('ALTER TABLE tournament_group DROP FOREIGN KEY FK_AC96D4DC41859289');
        $this->addSql('DROP TABLE division');
        $this->addSql('DROP TABLE match_set');
        $this->addSql('DROP TABLE payment');
        $this->addSql('DROP TABLE player');
        $this->addSql('DROP TABLE prize_payout');
        $this->addSql('DROP TABLE registration');
        $this->addSql('DROP TABLE tennis_match');
        $this->addSql('DROP TABLE tournament');
        $this->addSql('DROP TABLE tournament_group');
        $this->addSql('DROP TABLE `user`');
    }
}
