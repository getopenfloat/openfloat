-- All accounts use password: openfloat.
-- Users: 1 Ada, 2 Bruno, 3 Clara, 4 Diego. Administrator: 1 Moderator.
SET search_path TO lbaw2621, public;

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


-- More credit, so the extra bids and purchases below work.
INSERT INTO credit_movement (user_id, kind, amount)
VALUES
  (1, 'top_up', 3000), -- Ada
  (2, 'top_up', 3000), -- Bruno
  (3, 'top_up', 3000), -- Clara
  (4, 'top_up', 3000); -- Diego

-- More listings. Several sellers offer the same items so listing pages have similar listings.
-- Auctions end from minutes to months from now, so they do not all close together.
-- Sellers are 1 Ada, 2 Bruno, 3 Clara and 4 Diego. Stickers go on before the listing seals the snapshot.
DO $$
DECLARE r record; item bigint; created bigint;
BEGIN
  FOR r IN
    SELECT * FROM (VALUES
      -- seller, item, edition, kind, title, price, time left, sticker, sticker wear
      (1, 'skin-91a429af4a60', 'normal', 'fixed_price', 'Redline, minimal wear hunt', 66, NULL, NULL, NULL),
      (2, 'skin-91a429af4a60', 'normal', 'fixed_price', 'AK-47 Redline, cheap', 58, NULL, NULL, NULL),
      (3, 'skin-91a429af4a60', 'normal', 'fixed_price', 'Redline with a Crown', 88, NULL, 'sticker-37', 0.1),
      (4, 'skin-91a429af4a60', 'normal', 'fixed_price', 'Redline from Diego', 55, NULL, NULL, NULL),
      (4, 'skin-91a429af4a60', 'stattrak', 'fixed_price', 'StatTrak Redline', 140, NULL, NULL, NULL),
      (3, 'skin-8e45a15cf7f5', 'normal', 'fixed_price', 'M4A1-S Printstream', 120, NULL, NULL, NULL),
      (4, 'skin-8e45a15cf7f5', 'normal', 'fixed_price', 'Printstream, fresh', 135, NULL, NULL, NULL),
      (1, 'skin-32a30647e564', 'normal', 'fixed_price', 'Desert Eagle Printstream, Ada', 140, NULL, NULL, NULL),
      (1, 'skin-32a30647e564', 'normal', 'fixed_price', 'Deagle Printstream with Howling Dawn', 160, NULL, 'sticker-103', 0),
      (4, 'skin-32a30647e564', 'normal', 'fixed_price', 'Deagle Printstream', 155, NULL, NULL, NULL),
      (2, 'skin-cf4c11689014', 'normal', 'fixed_price', 'Kill Confirmed', 190, NULL, NULL, NULL),
      (4, 'skin-cf4c11689014', 'normal', 'fixed_price', 'USP-S Kill Confirmed, Diego', 210, NULL, NULL, NULL),
      (3, 'skin-bb633c21fc25', 'normal', 'fixed_price', 'AWP Asiimov, Clara', 85, NULL, NULL, NULL),
      (4, 'skin-bb633c21fc25', 'normal', 'fixed_price', 'AWP Asiimov, well kept', 92, NULL, NULL, NULL),
      (1, 'skin-405f5570d1f6', 'normal', 'fixed_price', 'Nightwish', 75, NULL, NULL, NULL),
      (2, 'skin-405f5570d1f6', 'stattrak', 'fixed_price', 'StatTrak Nightwish', 120, NULL, NULL, NULL),
      (2, 'skin-d229cfef01df', 'normal', 'fixed_price', 'Candy Apple', 6, NULL, NULL, NULL),
      (3, 'skin-8f578bc8c6ef', 'normal', 'fixed_price', 'Sand Dune', 2, NULL, NULL, NULL),
      (4, 'skin-47412dd518bb', 'normal', 'fixed_price', 'MAC-10 Silver', 9, NULL, NULL, NULL),
      (1, 'skin-42f5954907eb', 'normal', 'fixed_price', 'M4A1-S Nitro', 18, NULL, NULL, NULL),
      (1, 'crate-4846', 'normal', 'fixed_price', 'Recoil Case', 0.35, NULL, NULL, NULL),
      (2, 'crate-4846', 'normal', 'fixed_price', 'Recoil Case, one', 0.4, NULL, NULL, NULL),
      (3, 'crate-4880', 'normal', 'fixed_price', 'Revolution Case', 1.2, NULL, NULL, NULL),
      (4, 'crate-4880', 'normal', 'fixed_price', 'Revolution Case, Diego', 1.1, NULL, NULL, NULL),
      (1, 'crate-4698', 'normal', 'fixed_price', 'Fracture Case', 0.9, NULL, NULL, NULL),
      (2, 'crate-4061', 'normal', 'fixed_price', 'Chroma Case', 1.5, NULL, NULL, NULL),
      (3, 'crate-4717', 'normal', 'fixed_price', 'Operation Broken Fang Case', 1.8, NULL, NULL, NULL),
      (1, 'crate-4818', 'normal', 'fixed_price', 'Dreams & Nightmares Case', 0.7, NULL, NULL, NULL),
      (4, 'key-1392', 'normal', 'fixed_price', 'Recoil Case Key', 2.5, NULL, NULL, NULL),
      (3, 'key-1392', 'normal', 'fixed_price', 'Recoil Case Key, Clara', 2.6, NULL, NULL, NULL),
      (2, 'key-1388', 'normal', 'fixed_price', 'Operation Broken Fang Case Key', 2.4, NULL, NULL, NULL),
      (1, 'key-1393', 'normal', 'fixed_price', 'Revolution Case Key', 2.5, NULL, NULL, NULL),
      (1, 'sticker-103', 'normal', 'fixed_price', 'Howling Dawn sticker', 12, NULL, NULL, NULL),
      (2, 'sticker-103', 'normal', 'fixed_price', 'Howling Dawn', 14, NULL, NULL, NULL),
      (3, 'sticker-103', 'normal', 'fixed_price', 'Howling Dawn, Clara', 13, NULL, NULL, NULL),
      (4, 'sticker-37', 'normal', 'fixed_price', 'Crown (Foil) sticker', 95, NULL, NULL, NULL),
      (3, 'sticker-37', 'normal', 'fixed_price', 'Crown (Foil)', 92, NULL, NULL, NULL),
      (4, 'sticker_slab-37', 'normal', 'fixed_price', 'Crown (Foil) slab', 140, NULL, NULL, NULL),
      (2, 'keychain-1', 'normal', 'fixed_price', 'Lil'' Ava charm', 22, NULL, NULL, NULL),
      (1, 'patch-4550', 'normal', 'fixed_price', 'Crazy Banana patch', 8, NULL, NULL, NULL),
      (3, 'agent-4732', 'normal', 'fixed_price', 'Number K', 30, NULL, NULL, NULL),
      (4, 'collectible-874', 'normal', 'fixed_price', '5 Year Veteran Coin', 45, NULL, NULL, NULL),
      (2, 'collectible-6001', 'genuine', 'fixed_price', 'Dust II Pin', 20, NULL, NULL, NULL),
      (1, 'skin-39fd4dd08be3', 'normal', 'auction', 'Talon Knife Slaughter', 600, '90 days', NULL, NULL),
      (2, 'skin-d466b1683b88', 'normal', 'auction', 'Bayonet Doppler', 450, '60 days', NULL, NULL),
      (3, 'skin-c1ae7186f829', 'normal', 'auction', 'Sport Gloves Vice, Clara', 380, '30 days', NULL, NULL),
      (4, 'skin-be400920aea9', 'normal', 'auction', 'Specialist Gloves Tiger Strike', 420, '120 days', NULL, NULL),
      (1, 'skin-09205674e246', 'normal', 'auction', 'AK-47 Asiimov, Ada', 90, '14 days', NULL, NULL),
      (2, 'skin-09205674e246', 'stattrak', 'auction', 'StatTrak Asiimov', 180, '7 days', NULL, NULL),
      (3, 'skin-bb633c21fc25', 'souvenir', 'auction', 'Souvenir AWP Asiimov', 250, '45 days', NULL, NULL),
      (4, 'skin-8e45a15cf7f5', 'stattrak', 'auction', 'StatTrak M4A1-S Printstream', 260, '21 days', 'sticker-37', 0),
      (3, 'skin-99526dbb85e6', 'stattrak', 'auction', 'StatTrak Umbral Rabbit', 140, '10 days', NULL, NULL),
      (1, 'skin-7dc4b0b65850', 'normal', 'auction', 'USP-S The Traitor', 40, '5 days', NULL, NULL),
      (2, 'skin-7dc4b0b65850', 'stattrak', 'auction', 'StatTrak The Traitor', 70, '75 days', NULL, NULL),
      (4, 'crate-4006', 'normal', 'auction', 'DreamHack 2013 Souvenir Package', 300, '100 days', NULL, NULL),
      (2, 'crate-4012', 'normal', 'auction', 'Sticker Capsule 2', 3, '35 days', NULL, NULL),
      (1, 'crate-4846', 'normal', 'auction', 'Recoil Case, half day', 1, '12 hours', NULL, NULL),
      (4, 'skin-47412dd518bb', 'normal', 'auction', 'Silver quick auction', 5, '12 minutes', NULL, NULL),
      (4, 'skin-d229cfef01df', 'normal', 'auction', 'Withdrawn Candy Apple', 3, '3 days', NULL, NULL)
    ) AS t (seller, code, edition, kind, title, price, time_left, sticker, wear)
  LOOP
    item := create_local_item(r.seller, (
      SELECT v.id FROM item_variant v JOIN item i ON i.id = v.item_id
      WHERE i.catalogue_code = r.code AND v.edition = r.edition::special_variant));
    IF r.sticker IS NOT NULL THEN
      INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear)
      SELECT s.id, v.id, 0, 0, r.wear
      FROM item_snapshot s, item_variant v JOIN item i ON i.id = v.item_id
      WHERE s.instance_id = item AND s.sealed_at IS NULL AND i.catalogue_code = r.sticker AND v.edition = 'normal';
    END IF;
    created := create_listing_draft(r.seller, item, r.kind::listing_kind, r.title, r.price,
      clock_timestamp() + r.time_left::interval);
    PERFORM publish_listing(r.seller, created);
  END LOOP;
END
$$;

-- Completed sales of items that are also listed, so the listing pages have prices to compare with.
DO $$
DECLARE r record; created bigint;
BEGIN
  FOR r IN
    SELECT * FROM (VALUES
      -- seller, buyer, item, edition, title, price
      (3, 1, 'skin-91a429af4a60', 'normal', 'Redline, sold', 52),
      (4, 2, 'skin-91a429af4a60', 'normal', 'Redline, sold again', 57),
      (2, 3, 'skin-91a429af4a60', 'normal', 'Redline, sold third', 63),
      (3, 4, 'skin-8e45a15cf7f5', 'normal', 'Printstream, sold', 118),
      (1, 2, 'skin-8e45a15cf7f5', 'normal', 'Printstream, sold again', 124),
      (2, 4, 'skin-32a30647e564', 'normal', 'Deagle Printstream, sold', 148),
      (4, 1, 'skin-bb633c21fc25', 'normal', 'AWP Asiimov, sold', 79),
      (1, 3, 'crate-4846', 'normal', 'Recoil Case, sold', 0.3),
      (4, 2, 'crate-4846', 'normal', 'Recoil Case, sold again', 0.33),
      (3, 1, 'sticker-103', 'normal', 'Howling Dawn, sold', 11),
      (4, 2, 'skin-8e45a15cf7f5', 'stattrak', 'StatTrak Printstream, sold', 250),
      (1, 3, 'skin-8e45a15cf7f5', 'stattrak', 'StatTrak Printstream, sold again', 238),
      (3, 1, 'skin-c1ae7186f829', 'normal', 'Sport Gloves Vice, sold', 360),
      (2, 4, 'skin-c1ae7186f829', 'normal', 'Sport Gloves Vice, sold again', 372),
      (1, 3, 'skin-39fd4dd08be3', 'normal', 'Talon Knife Slaughter, sold', 580),
      (2, 4, 'skin-39fd4dd08be3', 'normal', 'Talon Knife Slaughter, sold again', 610),
      (2, 1, 'skin-d466b1683b88', 'normal', 'Bayonet Doppler, sold', 430),
      (4, 3, 'skin-d466b1683b88', 'normal', 'Bayonet Doppler, sold again', 445),
      (2, 3, 'skin-09205674e246', 'stattrak', 'StatTrak Asiimov, sold', 170),
      (3, 4, 'skin-09205674e246', 'stattrak', 'StatTrak Asiimov, sold again', 185),
      (1, 3, 'skin-09205674e246', 'normal', 'AK-47 Asiimov, sold', 85),
      (3, 2, 'skin-bb633c21fc25', 'souvenir', 'Souvenir AWP Asiimov, sold', 240),
      (3, 4, 'skin-99526dbb85e6', 'stattrak', 'StatTrak Umbral Rabbit, sold', 135),
      (1, 2, 'skin-99526dbb85e6', 'stattrak', 'StatTrak Umbral Rabbit, sold again', 128),
      (1, 4, 'skin-7dc4b0b65850', 'normal', 'USP-S The Traitor, sold', 38),
      (2, 3, 'skin-7dc4b0b65850', 'stattrak', 'StatTrak The Traitor, sold', 68),
      (4, 2, 'skin-be400920aea9', 'normal', 'Specialist Gloves Tiger Strike, sold', 410),
      (4, 3, 'skin-91a429af4a60', 'stattrak', 'StatTrak Redline, sold', 135),
      (1, 4, 'skin-405f5570d1f6', 'normal', 'Nightwish, sold', 72),
      (2, 1, 'crate-4012', 'normal', 'Sticker Capsule 2, sold', 2.8),
      (4, 2, 'crate-4006', 'normal', 'DreamHack 2013 Souvenir Package, sold', 290)
    ) AS t (seller, buyer, code, edition, title, price)
  LOOP
    created := create_listing_draft(r.seller, create_local_item(r.seller, (
      SELECT v.id FROM item_variant v JOIN item i ON i.id = v.item_id
      WHERE i.catalogue_code = r.code AND v.edition = r.edition::special_variant)),
      'fixed_price', r.title, r.price);
    PERFORM publish_listing(r.seller, created);
    PERFORM buy_listing(r.buyer, created, r.price);
  END LOOP;
END
$$;

-- Ratings for two of those sales.
INSERT INTO seller_rating (purchase_id, score, comment)
SELECT p.id, t.score, t.comment
FROM (VALUES
  ('Redline, sold', 4, 'Fast and as described.'),
  ('Printstream, sold', 5, 'Great float, would buy again.')
) AS t (title, score, comment)
JOIN listing l ON l.title = t.title
JOIN purchase p ON p.listing_id = l.id;

-- Followers, then bids, so followers get new bid notifications.
INSERT INTO auction_follow (user_id, listing_id)
SELECT f.user_id, l.id
FROM (VALUES
  (3, 'Talon Knife Slaughter'), (4, 'Talon Knife Slaughter'),
  (3, 'Bayonet Doppler'), (4, 'Bayonet Doppler'),
  (2, 'Sport Gloves Vice, Clara'), (4, 'Sport Gloves Vice, Clara'),
  (3, 'StatTrak Asiimov'), (4, 'StatTrak Asiimov'),
  (2, 'StatTrak M4A1-S Printstream'), (3, 'StatTrak M4A1-S Printstream'),
  (3, 'Silver quick auction'),
  (3, 'Withdrawn Candy Apple')
) AS f (user_id, title)
JOIN listing l ON l.title = f.title;

SELECT place_bid(b.bidder, l.id, b.amount)
FROM (VALUES
  (2, 'Talon Knife Slaughter', 600), (3, 'Talon Knife Slaughter', 650), (4, 'Talon Knife Slaughter', 720),
  (1, 'Bayonet Doppler', 450), (4, 'Bayonet Doppler', 500),
  (1, 'Sport Gloves Vice, Clara', 380), (2, 'Sport Gloves Vice, Clara', 400), (1, 'Sport Gloves Vice, Clara', 420),
  (1, 'StatTrak Asiimov', 180), (3, 'StatTrak Asiimov', 190),
  (2, 'StatTrak Umbral Rabbit', 150),
  (1, 'StatTrak M4A1-S Printstream', 260), (2, 'StatTrak M4A1-S Printstream', 275)
) AS b (bidder, title, amount)
JOIN listing l ON l.title = b.title
ORDER BY l.id, b.amount;

-- Diego withdraws an auction that Clara follows. The scheduler's run then announces the auction ending in minutes,
-- which has no bids because a bid in the last 30 minutes would extend its deadline.
SELECT delete_listing(4, (SELECT id FROM listing WHERE title = 'Withdrawn Candy Apple'));
SELECT process_due_events();

-- Sticker crafts and charms: up to 5 stickers, or 3 patches on the agent, plus one charm with its pattern.
DO $$
DECLARE r record; item bigint; created bigint; snap bigint; n integer;
BEGIN
  FOR r IN
    SELECT * FROM (VALUES
      -- seller, item, edition, kind, title, price, time left, stickers or patches, their wear, charm, charm pattern
      (1, 'skin-91a429af4a60', 'normal', 'auction', 'Redline, Bish Bash Bosh craft', 140, '9 days',
        ARRAY['sticker-31', 'sticker-32', 'sticker-33'], ARRAY[0, 0, 0]::numeric[], 'keychain-7', 412),
      (2, 'skin-09205674e246', 'normal', 'fixed_price', 'AK-47 Asiimov, 4x Headhunter', 260, NULL,
        ARRAY['sticker-108', 'sticker-108', 'sticker-108', 'sticker-108'], ARRAY[0, 0, 0, 0.12], NULL, NULL),
      (3, 'skin-bb633c21fc25', 'normal', 'auction', 'AWP Asiimov, Flammable and Hot Wurst', 190, '18 days',
        ARRAY['sticker-107', 'sticker-107', 'sticker-37'], ARRAY[0, 0.2, 0], 'keychain-16', 77),
      (4, 'skin-8e45a15cf7f5', 'normal', 'fixed_price', 'Printstream, 5x Unicorn Holo', 310, NULL,
        ARRAY['sticker-368', 'sticker-368', 'sticker-368', 'sticker-368', 'sticker-368'], ARRAY[0, 0, 0, 0, 0], 'keychain-11', 903),
      (1, 'skin-32a30647e564', 'normal', 'fixed_price', 'Deagle Printstream, Lucky Cat and Lil'' Monster', 175, NULL,
        ARRAY['sticker-279'], ARRAY[0.05], 'keychain-9', 150),
      (2, 'skin-cf4c11689014', 'normal', 'auction', 'Kill Confirmed, Winged Defuser pair', 230, '6 days',
        ARRAY['sticker-118', 'sticker-118'], ARRAY[0, 0], 'keychain-2', 35),
      (3, 'skin-405f5570d1f6', 'normal', 'fixed_price', 'Nightwish, Kawaii Killer CT', 95, NULL,
        ARRAY['sticker-180', 'sticker-180', 'sticker-180'], ARRAY[0.3, 0.3, 0.6], NULL, NULL),
      (4, 'skin-7dc4b0b65850', 'normal', 'auction', 'The Traitor, Bomb Doge and Hot Howl', 60, '3 days',
        ARRAY['sticker-104', 'sticker-104'], ARRAY[0, 0.5], 'keychain-7', 640),
      (1, 'skin-99526dbb85e6', 'normal', 'fixed_price', 'Umbral Rabbit, 4x Howling Dawn', 85, NULL,
        ARRAY['sticker-103', 'sticker-103', 'sticker-103', 'sticker-103'], ARRAY[0, 0, 0, 0], NULL, NULL),
      (2, 'skin-405f5570d1f6', 'stattrak', 'auction', 'StatTrak Nightwish, full holo craft', 210, '25 days',
        ARRAY['sticker-31', 'sticker-32', 'sticker-33', 'sticker-368', 'sticker-108'], ARRAY[0, 0, 0, 0, 0], 'keychain-11', 12),
      (3, 'skin-42f5954907eb', 'normal', 'fixed_price', 'M4A1-S Nitro, budget craft', 24, NULL,
        ARRAY['sticker-104', 'sticker-180'], ARRAY[0.4, 0.7], 'keychain-2', 500),
      (4, 'skin-d229cfef01df', 'normal', 'fixed_price', 'Candy Apple with Lil'' Monster', 9, NULL,
        ARRAY[]::text[], ARRAY[]::numeric[], 'keychain-9', 222),
      (1, 'skin-47412dd518bb', 'normal', 'auction', 'MAC-10 Silver, Headhunter', 15, '2 days',
        ARRAY['sticker-108'], ARRAY[0.25], NULL, NULL),
      (2, 'skin-91a429af4a60', 'stattrak', 'fixed_price', 'StatTrak Redline, Crown and Flammable', 220, NULL,
        ARRAY['sticker-37', 'sticker-107', 'sticker-107'], ARRAY[0, 0, 0], 'keychain-16', 808),
      (3, 'agent-4732', 'normal', 'fixed_price', 'Number K, triple Crazy Banana', 45, NULL,
        ARRAY['patch-4550', 'patch-4550', 'patch-4550'], ARRAY[NULL, NULL, NULL]::numeric[], NULL, NULL)
    ) AS t (seller, code, edition, kind, title, price, time_left, attached, wears, charm, charm_seed)
  LOOP
    item := create_local_item(r.seller, (
      SELECT v.id FROM item_variant v JOIN item i ON i.id = v.item_id
      WHERE i.catalogue_code = r.code AND v.edition = r.edition::special_variant));
    SELECT id INTO snap FROM item_snapshot WHERE instance_id = item AND sealed_at IS NULL;
    n := COALESCE(array_length(r.attached, 1), 0);
    -- Stickers and patches fill slots 0, 1, 2...; the charm goes after them in its own slot 0.
    INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear)
    SELECT snap, v.id, a.position - 1, a.position - 1, r.wears[a.position]
    FROM unnest(r.attached) WITH ORDINALITY AS a (code, position)
      JOIN item i ON i.catalogue_code = a.code
      JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
    IF r.charm IS NOT NULL THEN
      INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, pattern_seed)
      SELECT snap, v.id, n, 0, r.charm_seed
      FROM item_variant v JOIN item i ON i.id = v.item_id
      WHERE i.catalogue_code = r.charm AND v.edition = 'normal';
    END IF;
    created := create_listing_draft(r.seller, item, r.kind::listing_kind, r.title, r.price,
      clock_timestamp() + r.time_left::interval);
    PERFORM publish_listing(r.seller, created);
  END LOOP;
END
$$;

INSERT INTO auction_follow (user_id, listing_id)
SELECT f.user_id, l.id
FROM (VALUES
  (2, 'Redline, Bish Bash Bosh craft'), (3, 'Redline, Bish Bash Bosh craft'),
  (1, 'AWP Asiimov, Flammable and Hot Wurst'), (4, 'Kill Confirmed, Winged Defuser pair'),
  (3, 'StatTrak Nightwish, full holo craft')
) AS f (user_id, title)
JOIN listing l ON l.title = f.title;

SELECT place_bid(b.bidder, l.id, b.amount)
FROM (VALUES
  (2, 'Redline, Bish Bash Bosh craft', 140), (3, 'Redline, Bish Bash Bosh craft', 155),
  (4, 'AWP Asiimov, Flammable and Hot Wurst', 190),
  (1, 'Kill Confirmed, Winged Defuser pair', 230), (4, 'Kill Confirmed, Winged Defuser pair', 245),
  (3, 'StatTrak Nightwish, full holo craft', 210),
  (2, 'The Traitor, Bomb Doge and Hot Howl', 65)
) AS b (bidder, title, amount)
JOIN listing l ON l.title = b.title
ORDER BY l.id, b.amount;

-- Months of daily sales of the popular editions, so the price history on the listing page has something to show.
-- Each edition drifts around a base price; days without a sale are skipped. Weapons sometimes sell with stickers.
-- The sales are completed now and moved into the past afterwards.
CREATE TEMP TABLE sale_time (purchase_id bigint PRIMARY KEY, sold_at timestamptz NOT NULL);

DO $$
DECLARE
  r record; vid bigint; day integer; k integer; slot integer; n integer;
  seller bigint; buyer bigint; price numeric; item bigint; snap bigint; created bigint; sold bigint; name text; pick text;
  stickers text[] := ARRAY['sticker-31', 'sticker-32', 'sticker-33', 'sticker-37', 'sticker-103', 'sticker-104',
    'sticker-107', 'sticker-108', 'sticker-118', 'sticker-180', 'sticker-279', 'sticker-368'];
BEGIN
  PERFORM setseed(0.42);
  FOR r IN
    SELECT * FROM (VALUES
      -- item, edition, base price, swing, chance of a sale per day, takes stickers
      ('skin-91a429af4a60', 'normal', 55, 0.12, 0.95, true),
      ('skin-91a429af4a60', 'stattrak', 138, 0.10, 0.5, true),
      ('skin-8e45a15cf7f5', 'normal', 125, 0.10, 0.8, true),
      ('skin-8e45a15cf7f5', 'stattrak', 245, 0.09, 0.45, true),
      ('skin-32a30647e564', 'normal', 150, 0.11, 0.7, true),
      ('skin-bb633c21fc25', 'normal', 85, 0.13, 0.8, true),
      ('skin-09205674e246', 'normal', 85, 0.12, 0.6, true),
      ('skin-09205674e246', 'stattrak', 175, 0.10, 0.35, true),
      ('skin-cf4c11689014', 'normal', 200, 0.09, 0.5, true),
      ('skin-405f5570d1f6', 'normal', 74, 0.12, 0.55, true),
      ('skin-99526dbb85e6', 'stattrak', 130, 0.10, 0.4, true),
      ('skin-7dc4b0b65850', 'normal', 38, 0.14, 0.6, true),
      ('skin-c1ae7186f829', 'normal', 365, 0.08, 0.22, false),
      ('skin-39fd4dd08be3', 'normal', 590, 0.07, 0.15, false),
      ('skin-d466b1683b88', 'normal', 440, 0.07, 0.15, false),
      ('crate-4846', 'normal', 0.32, 0.20, 0.9, false),
      ('crate-4880', 'normal', 1.2, 0.15, 0.7, false),
      ('sticker-103', 'normal', 11, 0.15, 0.5, false)
    ) AS t (code, edition, base, swing, busy, craftable)
  LOOP
    SELECT v.id, i.name INTO vid, name FROM item_variant v JOIN item i ON i.id = v.item_id
    WHERE i.catalogue_code = r.code AND v.edition = r.edition::special_variant;
    FOR day IN REVERSE 119..0 LOOP
      CONTINUE WHEN random() > r.busy;
      FOR k IN 1..(1 + floor(random() * 2)::integer) LOOP
        seller := 1 + floor(random() * 4)::integer;
        buyer := (seller + floor(random() * 3)::integer) % 4 + 1;
        price := r.base * (1 + r.swing * sin(day / 9.0 + r.base) + 0.0008 * (60 - day)) * (0.97 + random() * 0.06);
        item := create_local_item(seller, vid);
        n := 0;
        IF r.craftable AND random() < 0.3 THEN
          n := 1 + floor(random() * 5)::integer;
          SELECT id INTO snap FROM item_snapshot WHERE instance_id = item AND sealed_at IS NULL;
          FOR slot IN 0..n - 1 LOOP
            pick := stickers[1 + floor(random() * array_length(stickers, 1))::integer];
            INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear)
            SELECT snap, v.id, slot, slot, CASE WHEN random() < 0.3 THEN round(random()::numeric * 0.5, 2) ELSE 0 END
            FROM item_variant v JOIN item i ON i.id = v.item_id
            WHERE i.catalogue_code = pick AND v.edition = 'normal';
          END LOOP;
          price := price * (1 + 0.04 * n);
        END IF;
        price := greatest(round(price, 2), 0.05);
        created := create_listing_draft(seller, item, 'fixed_price', name, price);
        PERFORM publish_listing(seller, created);
        IF get_available_credit(buyer) < price THEN
          INSERT INTO credit_movement (user_id, kind, amount) VALUES (buyer, 'top_up', 2000);
        END IF;
        sold := buy_listing(buyer, created, price);
        INSERT INTO sale_time VALUES (sold, least(
          date_trunc('day', now()) - make_interval(days => day)
            + make_interval(hours => 8 + floor(random() * 15)::integer, mins => floor(random() * 60)::integer),
          now() - interval '5 minutes'));
      END LOOP;
    END LOOP;
  END LOOP;
END
$$;

-- Purchases and their credit are immutable, so lift that for this one backdating.
ALTER TABLE purchase DISABLE TRIGGER immutable_purchase;
ALTER TABLE credit_movement DISABLE TRIGGER immutable_movement;
UPDATE purchase p SET created_at = s.sold_at FROM sale_time s WHERE s.purchase_id = p.id;
UPDATE credit_movement m SET created_at = s.sold_at FROM sale_time s WHERE s.purchase_id = m.purchase_id;
ALTER TABLE credit_movement ENABLE TRIGGER immutable_movement;
ALTER TABLE purchase ENABLE TRIGGER immutable_purchase;

-- Keep the notification panels readable: these sales are history, not news.
DELETE FROM notification WHERE event_id IN (
  SELECT e.id FROM event e JOIN sale_time s ON s.purchase_id = e.purchase_id);

-- Bruno reports Ada's Redline auction; Moderator dismisses report 1.
INSERT INTO listing_report (reporter_id, listing_id, reason)
VALUES (2, 1, 'Please check the sticker description.');
UPDATE listing_report SET state = 'dismissed', reviewer_id = 1,
  reviewed_at = clock_timestamp(), decision_reason = 'The description matches the item.'
WHERE id = 1;
INSERT INTO moderation_action (administrator_id, kind, reason, listing_id)
VALUES (1, 'resolve_report', 'The description matches the item.', 1);

-- Bruno resells the Redline he bought from Ada (purchase 1) to Clara, who lists it again,
-- so that listing shows an item history with two earlier owners.
DO $$
DECLARE copy bigint; created bigint; sold bigint;
BEGIN
  SELECT id INTO copy FROM item_instance WHERE acquired_purchase_id = 1;
  created := create_listing_draft(2, copy, 'fixed_price', 'Redline, bought from Ada', 72);
  PERFORM publish_listing(2, created);
  sold := buy_listing(3, created, 72);
  SELECT id INTO copy FROM item_instance WHERE acquired_purchase_id = sold;
  created := create_listing_draft(3, copy, 'fixed_price', 'Redline with two previous owners', 85,
    NULL, 'Bought from Bruno, who bought it from Ada. See the item history.');
  PERFORM publish_listing(3, created);
END
$$;

-- Mark Bruno's first notification as read.
UPDATE notification SET read_at = clock_timestamp()
WHERE recipient_id = 2 AND event_id = (
  SELECT min(event_id) FROM notification WHERE recipient_id = 2);

-- Ada's items copied from a real Steam inventory, with their real stickers, patches and charms.
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.235836, 855 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-42f5954907eb' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'M4A1-S | Nitro (Field-Tested)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-69', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-77', 1, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-55', 2, 2, 0.270825, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-69', 3, 3, 0.502914, NULL, NULL, NULL, NULL, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.20649, 897 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-cf4c11689014' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'USP-S | Kill Confirmed (Field-Tested)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('keychain-28', 0, 0, NULL, 18.973013, 0.751814, 3.988019, NULL, NULL, 44826)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.075435, 690 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-ba052cf18c66' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'AK-47 | Bloodsport (Minimal Wear)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-3685', 0, 3, NULL, 0.056446, 0.016637, NULL, -3, NULL, NULL),
  ('keychain-28', 1, 0, NULL, 7.98958, 0.724884, 1.812397, NULL, NULL, 71021)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.247101, 528 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-bb633c21fc25' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'AWP | Asiimov (Field-Tested)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-1747', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-71', 1, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-71', 2, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-1941', 3, 3, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-326', 4, 3, NULL, 0.172529, -1.3e-05, NULL, 84, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.129405, 499 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-a8cc985f8710' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'SSG 08 | Memorial (Minimal Wear)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-6664', 0, 2, 0.64, -0.108453, -0.074192, NULL, 90, NULL, NULL),
  ('sticker-7895', 1, 0, NULL, 0.003985, -0.059819, NULL, 159, NULL, NULL),
  ('sticker-6664', 2, 2, 0.76, 0.12713, 0.018351, NULL, 30, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.040998, 199 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-d2229d2ac419' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Tec-9 | Red Quartz (Factory New)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-6664', 0, 1, 0.58, 0.171479, -0.07824, NULL, 144, NULL, NULL),
  ('sticker-6664', 1, 4, 0.75, 0.255788, -0.057964, NULL, NULL, NULL, NULL),
  ('sticker-6664', 2, 4, 0.41, 0.176669, -0.093343, NULL, -180, NULL, NULL),
  ('sticker-6664', 3, 4, 0.78, 0.099129, -0.056179, NULL, NULL, NULL, NULL),
  ('sticker-6664', 4, 4, 0.41, 0.020118, -0.092074, NULL, 180, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.133324, 143 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-f2567cfebfb7' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Galil AR | Control (Minimal Wear)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-6664', 0, 3, 0.71, -0.230121, -0.051194, NULL, -45, NULL, NULL),
  ('sticker-6664', 1, 2, 0.92, 0.321285, 0.016028, NULL, 135, NULL, NULL),
  ('sticker-6664', 2, 2, 0.92, 0.322036, -0.016449, NULL, -45, NULL, NULL),
  ('sticker-6664', 3, 2, 0.92, 0.379584, 0.014756, NULL, 135, NULL, NULL),
  ('sticker-6664', 4, 2, 0.93, 0.420385, 0.022173, NULL, -45, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.234581, 90 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-b10fdec34656' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'P250 | Asiimov (Field-Tested)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-6664', 0, 3, 0.73, -0.517827, -0.270081, NULL, -150, NULL, NULL),
  ('sticker-6664', 1, 3, 0.78, 0.022824, -0.326051, NULL, -87, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.038814, 419 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-ff8258cd7dac' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'M4A4 | Converter (Factory New)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-7891', 0, 3, NULL, -0.316422, 0.033168, NULL, 63, NULL, NULL),
  ('sticker-7888', 1, 3, NULL, -0.214302, 0.021263, NULL, -42, NULL, NULL),
  ('sticker-7885', 2, 3, NULL, -0.262869, 0.013351, NULL, -84, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, NULL, NULL FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'agent-4772' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Lieutenant Rex Krikey | SEAL Frogman');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('patch-5087', 0, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, NULL, NULL FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'agent-4732' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Number K | The Professionals');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('patch-4569', 0, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('patch-4586', 1, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.093798, 435 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-71b2f3cff45c' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Glock-18 | Royal Legion (Minimal Wear)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-1568', 0, 1, 1, NULL, NULL, NULL, NULL, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.069495, 147 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-8f997b65f837' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Desert Eagle | Oxide Blaze (Factory New)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-5275', 0, 3, 0.49457, -0.126991, -0.036064, NULL, -93, NULL, NULL),
  ('sticker-5275', 1, 3, 0.503949, -0.111853, 0.026373, NULL, -93, NULL, NULL),
  ('sticker-5275', 2, 3, 0.469768, -0.13058, -0.003771, NULL, -93, NULL, NULL),
  ('sticker-5275', 3, 2, 0.414302, -0.414513, -0.033193, NULL, -93, NULL, NULL),
  ('sticker-5275', 4, 3, 0.373664, -0.146279, 0.021441, NULL, -93, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';

ANALYZE;
