ALTER TABLE `sek_message` DROP CHECK `sek_message_type_check`;
ALTER TABLE `sek_message` ADD CONSTRAINT `sek_message_type_check` CHECK (
    `type` IN ('text','image','file','audio','location','system','broadcast_order','poll','order','order_action')
);
