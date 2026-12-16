
ALTER TABLE `p022tea`.`users`
    ADD `id_update_system` INT NOT NULL DEFAULT 0 AFTER `active`,
    ADD `is_view` BOOLEAN NOT NULL DEFAULT FALSE AFTER `id_update_system`;
