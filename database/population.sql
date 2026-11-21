-- All accounts use password: openfloat.
-- Users: 1 Ada, 2 Bruno, 3 Clara, 4 Diego. Administrator: 1 Moderator.
SET search_path TO lbaw2621, public;

BEGIN ISOLATION LEVEL SERIALIZABLE;

-- Administrator and four users.
INSERT INTO administrator (email, name, password_hash)
VALUES ('moderator@example.com', 'Moderator',
'$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO');

INSERT INTO user_account (email, display_name, password_hash)
VALUES
  ('ada@example.com', 'Ada', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO'),
  ('bruno@example.com', 'Bruno', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO'),
  ('clara@example.com', 'Clara', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO'),
  ('diego@example.com', 'Diego', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO');

INSERT INTO credit_movement (user_id, kind, amount)
VALUES
  (1, 'top_up', 1000), -- Ada
  (2, 'top_up', 1500), -- Bruno
  (3, 'top_up', 1200), -- Clara
  (4, 'top_up', 1000); -- Diego

-- Ada's inventory, instances 1 to 4: two Redlines, a Souvenir Redline and a Printstream.
SELECT create_local_item(1, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-91a429af4a60') AND edition = 'normal'));
SELECT create_local_item(1, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-91a429af4a60') AND edition = 'normal'));
SELECT create_local_item(1, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-91a429af4a60') AND edition = 'souvenir'));
SELECT create_local_item(1, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-8e45a15cf7f5') AND edition = 'normal'));

-- Bruno's inventory, instances 5 and 6: AWP Asiimov and Desert Eagle Printstream.
SELECT create_local_item(2, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-bb633c21fc25') AND edition = 'normal'));
SELECT create_local_item(2, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-32a30647e564') AND edition = 'normal'));

-- Clara's inventory, instances 7 and 8: USP-S Kill Confirmed and Sport Gloves Vice.
SELECT create_local_item(3, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-cf4c11689014') AND edition = 'normal'));
SELECT create_local_item(3, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-c1ae7186f829') AND edition = 'normal'));

-- Diego's inventory, instance 9: AK-47 Asiimov.
SELECT create_local_item(4, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-09205674e246') AND edition = 'normal'));

-- Instance 10: Bruno's StatTrak Printstream. Instance 11: Clara's Umbral Rabbit.
SELECT create_local_item(2, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-8e45a15cf7f5') AND edition = 'stattrak'));
SELECT create_local_item(3, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-99526dbb85e6') AND edition = 'normal'));

-- Put a Crown sticker on Ada's first Redline before its listing snapshot is sealed.
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear)
VALUES (
   (SELECT id FROM item_snapshot WHERE instance_id = 1 AND sealed_at IS NULL),
   (SELECT id FROM item_variant WHERE item_id = (
     SELECT id FROM item WHERE catalogue_code = 'sticker-37') AND edition = 'normal'),
   0, 0, 0.04
);

-- Stickers on instances 10 and 11: Crown and Howling Dawn.
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear)
SELECT s.id, v.id, a.attachment_index, a.slot, a.wear
FROM (VALUES
  (10, 'sticker-37', 0, 0, 0.3),
  (10, 'sticker-37', 1, 1, 0.6),
  (10, 'sticker-103', 2, 2, 0.8),
  (11, 'sticker-37', 0, 0, 0),
  (11, 'sticker-103', 1, 1, 0.6)
) AS a (instance_id, code, attachment_index, slot, wear)
JOIN item_snapshot s ON s.instance_id = a.instance_id AND s.sealed_at IS NULL
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';

-- Listings 1 to 4 belong to Ada. Listing 4 stays a draft.
SELECT create_listing_draft(1, 1, 'auction', 'Redline with Crown', 45,
  clock_timestamp() + interval '2 days', 'AK-47 Redline with a Crown sticker.');
SELECT publish_listing(1, 1);
SELECT create_listing_draft(1, 2, 'fixed_price', 'Redline direct sale', 60);
SELECT publish_listing(1, 2);
SELECT create_listing_draft(1, 3, 'fixed_price', 'Souvenir Redline', 90);
SELECT publish_listing(1, 3);
SELECT create_listing_draft(1, 4, 'fixed_price', 'Printstream draft', 100);

-- Listings 5 and 6 belong to Bruno; listing 7 belongs to Clara.
SELECT create_listing_draft(2, 5, 'auction', 'AWP Asiimov auction', 80,
  clock_timestamp() + interval '3 days');
SELECT publish_listing(2, 5);
SELECT create_listing_draft(2, 6, 'fixed_price', 'Desert Eagle Printstream', 150);
SELECT publish_listing(2, 6);
SELECT create_listing_draft(3, 7, 'fixed_price', 'USP-S Kill Confirmed', 200);
SELECT publish_listing(3, 7);

-- Listings 8 and 9: sticker crafts at auction.
SELECT create_listing_draft(2, 10, 'auction', 'StatTrak Printstream auction', 150,
  clock_timestamp() + interval '1 day', 'Printstream with three stickers.');
SELECT publish_listing(2, 8);
SELECT create_listing_draft(3, 11, 'auction', 'Umbral Rabbit auction', 60,
  clock_timestamp() + interval '3 days', 'Glock-18 Umbral Rabbit with Crown and Howling Dawn stickers.');
SELECT publish_listing(3, 9);

-- Listings 10 to 12: auctions with longer deadlines, so there is always something to follow.
-- Instance 12: Bruno's Talon Knife Slaughter.
SELECT create_local_item(2, (
  SELECT id FROM item_variant WHERE item_id = (
    SELECT id FROM item WHERE catalogue_code = 'skin-39fd4dd08be3') AND edition = 'normal'));
SELECT create_listing_draft(3, 8, 'auction', 'Sport Gloves Vice auction', 300,
  clock_timestamp() + interval '14 days');
SELECT publish_listing(3, 10);
SELECT create_listing_draft(4, 9, 'auction', 'AK-47 Asiimov auction', 120,
  clock_timestamp() + interval '7 days');
SELECT publish_listing(4, 11);
SELECT create_listing_draft(2, 12, 'auction', 'Talon Knife Slaughter auction', 400,
  clock_timestamp() + interval '30 days');
SELECT publish_listing(2, 12);

INSERT INTO auction_follow (user_id, listing_id) VALUES
  (2, 1), -- Bruno follows Ada's Redline auction.
  (3, 1), -- Clara follows Ada's Redline auction.
  (3, 5); -- Clara follows Bruno's AWP Asiimov auction.
-- Bruno and Clara bid on Ada's Redline; Clara also bids on Bruno's AWP.
SELECT place_bid(2, 1, 45);
SELECT place_bid(3, 1, 50);
SELECT place_bid(3, 5, 80);
-- Ada and Diego bid on Bruno's Printstream.
SELECT place_bid(1, 8, 150);
SELECT place_bid(4, 8, 175);

-- Bruno buys listing 2.
SELECT buy_listing(2, 2, 60);
-- Purchase 1: Bruno rates Ada's completed Redline sale.
INSERT INTO seller_rating (purchase_id, score, comment)
VALUES (1, 5, 'Smooth transaction.');


-- Bruno reports Ada's Redline auction; Moderator dismisses report 1.
INSERT INTO listing_report (reporter_id, listing_id, reason)
VALUES (2, 1, 'Please check the sticker description.');
UPDATE listing_report SET state = 'dismissed', reviewer_id = 1,
  reviewed_at = clock_timestamp(), decision_reason = 'The description matches the item.'
WHERE id = 1;
INSERT INTO moderation_action (administrator_id, kind, reason, listing_id)
VALUES (1, 'resolve_report', 'The description matches the item.', 1);

-- Mark Bruno's first notification as read.
UPDATE notification SET read_at = clock_timestamp()
WHERE recipient_id = 2 AND event_id = (
  SELECT min(event_id) FROM notification WHERE recipient_id = 2);

COMMIT;
ANALYZE;
