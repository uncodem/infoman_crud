USE infoman_db;

INSERT INTO PERMISSION (PERM_LEVEL, PERM_TICKET, PERM_BAN, PERM_KICK) VALUES
(0, FALSE, FALSE, FALSE),
(1, FALSE, TRUE, TRUE),
(2, TRUE, TRUE, TRUE);

INSERT INTO TAGS (TAG_ID, TAG_NAME, TAG_DESC) VALUES
(1, 'ACCOUNTS', 'Use this tag for any account related issues (E.g. Recovery, Forgotten Password, etc.)'),
(2, 'FINANCE', 'Use this tag for any finance related issues (E.g. Refunds, transaction failures, etc.)'),
(3, 'BUGS', 'Use this tag for any gameplay exploits and unintended behavior.'),
(4, 'MODERATION', 'Use this tag for account moderation purposes (E.g. Ban appeals, Cheater Reports).');

INSERT INTO ACCOUNTS (ACC_ID, ACC_NAME, ACC_BAN_PERIOD, ACC_TAG, PERM_LEVEL) VALUES
('0e41610b-13fe-4242-aa79-12f3f6a2d669', 'Anaoa', NULL, 'PLAYER', 0),
('66018e49-74ef-4b7a-bc69-ea08715eb483', 'Javariced', NULL, 'ADMIN', 1),
('a3807585-0799-43fa-bc0e-90b24ed5c755', 'Quantavious Dinglius', '2026-10-31 00:00:00', 'PLAYER', 0),
('73161fc5-008d-40b4-892e-ac1dd65d82ae', 'Cadio', NULL, 'ADMIN', 2),
('fbcf9c23-1ee9-4fba-b8a4-1de6412cf55c', 'fe1ik', NULL, 'PLAYER', 0);

INSERT INTO PLAYER (PLAYER_ID, PLAYER_NAME, PLAYER_REGION, ACC_ID) VALUES
(1, 'CabbageUwUBoy', 'ASIA', 'a3807585-0799-43fa-bc0e-90b24ed5c755'),
(2, 'imapyromain', 'OCEANIA', '0e41610b-13fe-4242-aa79-12f3f6a2d669'),
(3, 'Noobmaster69', 'EUROPE', 'fbcf9c23-1ee9-4fba-b8a4-1de6412cf55c');

INSERT INTO TICKET (TK_ID, TK_DESC, TK_CREATE_DATE, TK_RESOLVE_DATE, TK_STATUS, TAG_ID, ACC_ID) VALUES
(1, 'Ban Appeal. I promise I will be a good boy.', '2026-09-15 09:37:00', '2026-09-15 09:50:00', TRUE, 4, 'a3807585-0799-43fa-bc0e-90b24ed5c755'),
(2, 'I tried to cancel my subscription but the website keeps crashing whenever I am about to click the button.', '2026-09-15 18:52:00', NULL, FALSE, 3, '0e41610b-13fe-4242-aa79-12f3f6a2d669'),
(3, 'You said you will give back my money in 3-5 business days. It has been a full 1 and a half week! Give me my money back bozos!!!', '2026-09-17 14:20:00', NULL, FALSE, 2, 'fbcf9c23-1ee9-4fba-b8a4-1de6412cf55c'),
(4, 'I cannot access my other account. Help!', '2026-09-18 21:09:00', '2026-09-21 16:04:00', TRUE, 1, '73161fc5-008d-40b4-892e-ac1dd65d82ae'),
(5, 'AK-47 keeps one shotting me. I think this is a bug. Fix it!', '2026-09-18 23:57:00', '2026-09-19 00:04:00', TRUE, 3, '66018e49-74ef-4b7a-bc69-ea08715eb483');

INSERT INTO CHAT_MESSAGE (CHAT_MSG_ID, CHAT_MSG, CHAT_TIMESTAMP, ACC_ID, TK_ID) VALUES
(1, 'You have to provide a valid reason for you to be unbanned. Therefore, you are still banned.', '2026-09-15 09:49:00', '73161fc5-008d-40b4-892e-ac1dd65d82ae', 1),
(2, 'We will coordinate with our finance department for your concern. May I ask for your transaction receipt number? Thank you for your patience.', '2026-09-18 11:50:00', '73161fc5-008d-40b4-892e-ac1dd65d82ae', 3),
(3, 'I think that is just a skill issue on your part.', '2026-09-19 00:01:00', '73161fc5-008d-40b4-892e-ac1dd65d82ae', 5);
