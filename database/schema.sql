-- A5. Drops and recreates the lbaw2621 schema.
DROP SCHEMA IF EXISTS lbaw2621 CASCADE;

CREATE SCHEMA lbaw2621;

SET search_path TO lbaw2621, public;

-- Domains and fixed-value types.
CREATE DOMAIN nonempty AS text CHECK (length(btrim(VALUE)) > 0);

CREATE DOMAIN credit AS numeric(12, 2) CHECK (VALUE <> 'NaN'::numeric);

CREATE DOMAIN fraction AS numeric CHECK (VALUE BETWEEN 0 AND 1);
CREATE TYPE attachment_kind AS ENUM ('sticker', 'charm', 'patch');
CREATE TYPE item_origin AS ENUM ('local', 'steam');
CREATE TYPE account_state AS ENUM ('invited', 'active', 'blocked', 'closed');
CREATE TYPE refresh_result AS ENUM ('pending', 'complete', 'partial', 'private', 'failed');
CREATE TYPE exterior AS ENUM ('factory_new', 'minimal_wear', 'field_tested', 'well_worn',
  'battle_scarred');
CREATE TYPE special_variant AS ENUM ('normal', 'stattrak', 'souvenir', 'genuine');
CREATE TYPE listing_kind AS ENUM ('auction', 'fixed_price');
CREATE TYPE listing_state AS ENUM ('draft', 'active', 'ended', 'stopped');
CREATE TYPE movement_kind AS ENUM ('top_up', 'purchase_debit', 'purchase_credit');
CREATE TYPE report_state AS ENUM ('open', 'resolved', 'dismissed');
CREATE TYPE action_kind AS ENUM ('create_user', 'edit_user', 'block_user', 'unblock_user',
  'close_user', 'stop_listing', 'redact_listing', 'redact_rating', 'resolve_report');
CREATE TYPE notification_kind AS ENUM ('new_bid', 'ending', 'ended', 'deleted', 'stopped', 'winner',
  'purchase', 'price_alert');

-- Accounts, preferences and the optional Steam connection.
CREATE TABLE user_account (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, email nonempty UNIQUE CHECK (email = lower(btrim(email))), password_hash nonempty, remember_token varchar(100), reset_token_hash text UNIQUE,
  reset_expires_at timestamptz, display_name nonempty NOT NULL, biography nonempty, picture nonempty,
  state account_state NOT NULL DEFAULT 'active', created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, closed_at timestamptz, CHECK ((state = 'closed') = (closed_at IS NOT NULL)),
  CHECK ((reset_token_hash IS NULL) = (reset_expires_at IS NULL)), CHECK ((state = 'closed' AND email IS NULL AND password_hash IS NULL AND reset_token_hash IS NULL AND reset_expires_at IS NULL) OR (state <> 'closed' AND email IS NOT NULL AND password_hash IS NOT NULL)), CHECK (closed_at >= created_at), CHECK (reset_expires_at >= created_at)
);

CREATE TABLE steam_connection (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, user_id bigint NOT NULL UNIQUE REFERENCES user_account, steam_identity text NOT NULL UNIQUE CHECK (steam_identity ~ '^[0-9]{17}$'), connected_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_synced_at timestamptz, sync_result refresh_result, sync_detail nonempty, CHECK (last_synced_at >= connected_at)
);

CREATE TABLE administrator (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, email nonempty NOT NULL UNIQUE CHECK (email = lower(btrim(email))), name nonempty NOT NULL, password_hash nonempty NOT NULL,
  created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE notification_settings (
  user_id bigint PRIMARY KEY REFERENCES user_account ON DELETE CASCADE, snoozed_until timestamptz, follow_bid boolean NOT NULL DEFAULT TRUE, follow_ending boolean NOT NULL DEFAULT TRUE,
  follow_ended boolean NOT NULL DEFAULT TRUE, follow_deleted boolean NOT NULL DEFAULT TRUE, follow_stopped boolean NOT NULL DEFAULT TRUE, follow_winner boolean NOT NULL DEFAULT TRUE
);

-- Catalogue: categories, rarities, collections and item definitions.
CREATE TABLE category (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, code nonempty NOT NULL UNIQUE, name nonempty NOT NULL, parent_id bigint REFERENCES category,
  attachment_kind attachment_kind, CHECK (parent_id <> id)
);

CREATE TABLE rarity (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, code nonempty NOT NULL UNIQUE, name nonempty NOT NULL, color text CHECK (color ~ '^#[0-9a-fA-F]{6}$'),
  image nonempty
);

CREATE TABLE collection (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, catalogue_code nonempty NOT NULL UNIQUE, name nonempty NOT NULL, description nonempty,
  image nonempty, release_date date
);

CREATE TABLE item (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, catalogue_code nonempty NOT NULL UNIQUE, name nonempty NOT NULL, description nonempty,
  image nonempty, category_id bigint NOT NULL REFERENCES category, rarity_id bigint REFERENCES rarity, collection_id bigint REFERENCES collection, definition_index nonempty,
  paint_index nonempty, phase nonempty, effect nonempty, tint nonempty,
  team nonempty, video nonempty, min_float fraction, max_float fraction,
  enclosed_sticker_id bigint UNIQUE REFERENCES item, CHECK ((min_float IS NULL) = (max_float IS NULL)), CHECK (min_float <= max_float), CHECK (enclosed_sticker_id <> id)
);

CREATE TABLE item_variant (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, item_id bigint NOT NULL REFERENCES item, edition special_variant NOT NULL DEFAULT 'normal', image nonempty,
  UNIQUE (item_id, edition)
);

CREATE TABLE container_content (
  container_id bigint REFERENCES item, variant_id bigint REFERENCES item_variant, PRIMARY KEY (container_id, variant_id)
);

CREATE TABLE key_compatibility (
  key_id bigint REFERENCES item, container_id bigint REFERENCES item, PRIMARY KEY (key_id, container_id),
  CHECK (key_id <> container_id)
);

CREATE TABLE attachment_rule (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, category_id bigint NOT NULL REFERENCES category, kind attachment_kind NOT NULL, slot_count smallint NOT NULL CHECK (slot_count > 0),
  UNIQUE (category_id, kind)
);

-- Owned copies, observations and attachments.
CREATE TABLE item_instance (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, user_id bigint NOT NULL REFERENCES user_account, variant_id bigint NOT NULL REFERENCES item_variant, float_value fraction,
  pattern_seed integer CHECK (pattern_seed >= 0), available boolean NOT NULL DEFAULT TRUE, origin item_origin NOT NULL DEFAULT 'local', source_identity text CHECK (source_identity ~ '^[0-9]{17}$'),
  asset_identifier nonempty, created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE (user_id, source_identity, asset_identifier), CHECK ((source_identity IS NULL) = (asset_identifier IS NULL)), CHECK (origin <> 'local' OR source_identity IS NULL)
);

CREATE TABLE item_snapshot (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, instance_id bigint NOT NULL REFERENCES item_instance, observed_name nonempty NOT NULL, recorded_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sealed_at timestamptz, custom_name nonempty, counter bigint CHECK (counter >= 0), tradable boolean,
  marketable boolean, tradable_after timestamptz, inspect_link nonempty, CHECK (sealed_at >= recorded_at)
);

CREATE UNIQUE INDEX one_current_snapshot ON item_snapshot (instance_id)
WHERE sealed_at IS NULL;

CREATE TABLE attachment (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, snapshot_id bigint NOT NULL REFERENCES item_snapshot, variant_id bigint NOT NULL REFERENCES item_variant, attachment_index integer NOT NULL CHECK (attachment_index >= 0),
  slot integer NOT NULL CHECK (slot >= 0), wear fraction, pattern_seed integer CHECK (pattern_seed >= 0), offset_x numeric,
  offset_y numeric, offset_z numeric, rotation numeric, scale numeric CHECK (scale > 0),
  UNIQUE (snapshot_id, attachment_index)
);

-- Listings and bids.
CREATE TABLE listing (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, snapshot_id bigint NOT NULL UNIQUE REFERENCES item_snapshot, kind listing_kind NOT NULL, title nonempty,
  description text NOT NULL DEFAULT '', state listing_state NOT NULL DEFAULT 'draft', price credit CHECK (price > 0), deadline timestamptz,
  created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, published_at timestamptz, ended_at timestamptz, deleted_at timestamptz,
  redacted_at timestamptz, stop_reason nonempty, CHECK (deadline > created_at), CHECK (kind = 'auction' OR deadline IS NULL), CHECK (state = 'draft' OR (title IS NOT NULL AND price IS NOT NULL AND published_at IS NOT NULL)),
  CHECK (state = 'draft' OR kind <> 'auction' OR deadline IS NOT NULL), CHECK ((state IN ('ended', 'stopped')) = (ended_at IS NOT NULL)), CHECK (state <> 'stopped' OR stop_reason IS NOT NULL), CHECK (published_at >= created_at),
  CHECK (ended_at >= published_at), CHECK (deleted_at >= created_at), CHECK (redacted_at >= created_at)
);

-- Search documents get their own table so listing rows stay small.
CREATE TABLE listing_search (
  listing_id bigint PRIMARY KEY REFERENCES listing ON DELETE CASCADE, search_document tsvector NOT NULL
);

CREATE TABLE bid (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, listing_id bigint NOT NULL REFERENCES listing, bidder_id bigint NOT NULL REFERENCES user_account, amount credit NOT NULL CHECK (amount > 0),
  placed_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, automatic boolean NOT NULL DEFAULT FALSE, UNIQUE (listing_id, amount)
);

CREATE TABLE automatic_bid_limit (
  listing_id bigint REFERENCES listing ON DELETE CASCADE, bidder_id bigint REFERENCES user_account ON DELETE CASCADE,
  maximum_amount credit NOT NULL CHECK (maximum_amount > 0), set_at timestamptz NOT NULL DEFAULT clock_timestamp(),
  PRIMARY KEY (listing_id, bidder_id)
);

CREATE TABLE auction_follow (
  user_id bigint REFERENCES user_account ON DELETE CASCADE, listing_id bigint REFERENCES listing, PRIMARY KEY (user_id, listing_id)
);

-- "Tell me when this item is on sale for at most max_price." A NULL filter means "any".
CREATE TABLE price_alert (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, user_id bigint NOT NULL REFERENCES user_account ON DELETE CASCADE, item_id bigint NOT NULL REFERENCES item, edition special_variant,
  kind listing_kind, max_price credit NOT NULL CHECK (max_price > 0), min_float fraction, max_float fraction,
  pattern_seed integer CHECK (pattern_seed BETWEEN 0 AND 1000), created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, CHECK (min_float <= max_float)
);

-- Purchases, credit and ratings.
CREATE TABLE purchase (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, listing_id bigint NOT NULL UNIQUE REFERENCES listing, buyer_id bigint NOT NULL REFERENCES user_account, winning_bid_id bigint UNIQUE REFERENCES bid,
  amount credit NOT NULL CHECK (amount > 0), created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE seller_rating (
  purchase_id bigint PRIMARY KEY REFERENCES purchase, score smallint NOT NULL CHECK (score BETWEEN 1 AND 5), comment nonempty, created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
  redacted_at timestamptz, CHECK (redacted_at IS NULL OR comment IS NULL), CHECK (redacted_at >= created_at)
);

CREATE TABLE credit_movement (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, user_id bigint NOT NULL REFERENCES user_account, purchase_id bigint REFERENCES purchase, amount credit NOT NULL,
  kind movement_kind NOT NULL, created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE (purchase_id, kind),
  CHECK ((kind = 'top_up') = (purchase_id IS NULL)), CHECK ((kind = 'purchase_debit' AND amount < 0) OR (kind <> 'purchase_debit' AND amount > 0))
);

-- Hashes of passwords a user has replaced, so they cannot go back to one.
CREATE TABLE password_history (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, user_id bigint NOT NULL REFERENCES user_account ON DELETE CASCADE, password_hash nonempty NOT NULL,
  replaced_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Moderation, events and notifications.
CREATE TABLE event (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, reference nonempty NOT NULL UNIQUE, kind notification_kind NOT NULL, summary nonempty NOT NULL,
  listing_id bigint REFERENCES listing, purchase_id bigint REFERENCES purchase, created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, CHECK (listing_id IS NULL OR purchase_id IS NULL)
);

CREATE TABLE notification (
  recipient_id bigint REFERENCES user_account ON DELETE CASCADE, event_id bigint REFERENCES event, read_at timestamptz, PRIMARY KEY (recipient_id, event_id)
);

CREATE TABLE listing_report (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, reporter_id bigint NOT NULL REFERENCES user_account, listing_id bigint NOT NULL REFERENCES listing, reason nonempty NOT NULL,
  state report_state NOT NULL DEFAULT 'open', created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, reviewer_id bigint REFERENCES administrator, reviewed_at timestamptz,
  decision_reason nonempty, CHECK ((state = 'open') = (reviewer_id IS NULL)), CHECK ((state = 'open') = (reviewed_at IS NULL)), CHECK ((state = 'open') = (decision_reason IS NULL)),
  CHECK (reviewed_at >= created_at)
);

CREATE TABLE moderation_action (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, administrator_id bigint NOT NULL REFERENCES administrator, kind action_kind NOT NULL, reason nonempty NOT NULL,
  user_id bigint REFERENCES user_account, listing_id bigint REFERENCES listing, created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, CHECK ((user_id IS NOT NULL AND listing_id IS NULL) OR (user_id IS NULL AND listing_id IS NOT NULL))
);
-- A6. Views, integrity triggers and indexes.
SET search_path TO lbaw2621, public;

-- Views we use in the app and in the triggers.
CREATE VIEW listing_owner AS
SELECT l.id AS listing_id, i.user_id AS seller_id, i.id AS instance_id FROM listing l
  JOIN item_snapshot o ON o.id = l.snapshot_id
  JOIN item_instance i ON i.id = o.instance_id;

-- The highest bid of each auction.
CREATE VIEW leading_bid AS
SELECT DISTINCT ON (listing_id) * FROM bid
ORDER BY listing_id, amount DESC;

-- Credit held by leading bids on open auctions.
CREATE VIEW credit_reservation AS
SELECT b.bidder_id AS user_id, b.listing_id, b.amount FROM leading_bid b
  JOIN listing l ON l.id = b.listing_id
WHERE l.state = 'active';

-- Float to exterior, same ranges as in CS2.
CREATE FUNCTION get_exterior_from_float (value fraction)
  RETURNS exterior LANGUAGE sql IMMUTABLE STRICT AS $$
  SELECT CASE WHEN value < 0.07 THEN 'factory_new'
    WHEN value < 0.15 THEN 'minimal_wear'
    WHEN value < 0.38 THEN 'field_tested'
    WHEN value < 0.45 THEN 'well_worn'
    ELSE 'battle_scarred'
    END::exterior
$$;

CREATE VIEW snapshot_details AS
SELECT o.*, i.user_id, i.variant_id, i.origin,
  i.float_value, i.pattern_seed, d.id AS item_id, d.name AS item_name,
  d.category_id, c.code AS category, v.edition, r.code AS rarity_code,
  r.name AS rarity, COALESCE(v.image, d.image) AS image, get_exterior_from_float (i.float_value) AS exterior
FROM item_snapshot o
  JOIN item_instance i ON i.id = o.instance_id
  JOIN item_variant v ON v.id = i.variant_id
  JOIN item d ON d.id = v.item_id
  JOIN category c ON c.id = d.category_id
  LEFT JOIN rarity r ON r.id = d.rarity_id;

-- A category and all its parents (used by search and attachment rules).
CREATE FUNCTION get_category_ancestors (target bigint)
  RETURNS TABLE (id bigint, code text, name text, depth integer)
  LANGUAGE sql
  AS $$
  WITH RECURSIVE ancestors AS (
    SELECT c.id, c.code, c.name, c.parent_id, 0 AS depth
    FROM category c
    WHERE c.id = target
    UNION ALL
    SELECT c.id, c.code, c.name, c.parent_id, a.depth + 1
    FROM category c
      JOIN ancestors a ON c.id = a.parent_id
  )
  SELECT id, code, name, depth FROM ancestors
$$;

-- A purchase gives the buyer a copy of the item with the same variant, float and pattern, so
-- those three find the same item in every owner's inventory. Items without a float (stickers,
-- cases...) are all alike, so for them only that one copy counts.
CREATE FUNCTION same_item (a item_instance, b item_instance) RETURNS boolean
  LANGUAGE sql IMMUTABLE
  AS $$
  SELECT a.id = b.id OR (a.float_value IS NOT NULL AND a.variant_id = b.variant_id
    AND a.float_value = b.float_value AND a.pattern_seed IS NOT DISTINCT FROM b.pattern_seed)
$$;

-- Every sale of one item on OpenFloat, newest first.
CREATE FUNCTION get_item_trades (target bigint)
  RETURNS TABLE (purchase_id bigint)
  LANGUAGE sql STABLE
  AS $$
  SELECT p.id
  FROM item_instance t
    JOIN item_instance i ON same_item (t, i)
    JOIN item_snapshot s ON s.instance_id = i.id
    JOIN listing l ON l.snapshot_id = s.id
    JOIN purchase p ON p.listing_id = l.id
  WHERE t.id = target
  ORDER BY p.created_at DESC, p.id DESC
$$;

-- For each of these items, the latest purchase that gave its owner the item (if any).
CREATE FUNCTION get_item_purchases (targets bigint[])
  RETURNS TABLE (instance_id bigint, purchase_id bigint)
  LANGUAGE sql STABLE
  AS $$
  SELECT DISTINCT ON (t.id) t.id, p.id
  FROM item_instance t
    JOIN item_instance i ON same_item (t, i)
    JOIN item_snapshot s ON s.instance_id = i.id
    JOIN listing l ON l.snapshot_id = s.id
    JOIN purchase p ON p.listing_id = l.id AND p.buyer_id = t.user_id
  WHERE t.id = ANY (targets)
  ORDER BY t.id, p.created_at DESC, p.id DESC
$$;

-- Is the account active? Also locks it so it can't get blocked/closed mid-trade.
CREATE FUNCTION require_active_account (actor bigint) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
  PERFORM 1 FROM user_account WHERE id = actor
    AND state = 'active'
  FOR UPDATE;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Account cannot trade';
  END IF;
END
$$;

-- What the user can actually spend (balance minus what their leading bids hold).
CREATE FUNCTION get_available_credit (actor bigint, excluding_listing bigint DEFAULT NULL) RETURNS numeric
LANGUAGE sql AS $$
  SELECT COALESCE((
      SELECT sum(amount) FROM credit_movement WHERE user_id = actor), 0) - COALESCE((
      SELECT sum(amount) FROM credit_reservation WHERE user_id = actor
        AND listing_id IS DISTINCT FROM excluding_listing), 0)
$$;

-- Save the event and notify everyone in the auction (only once per event).
-- The actor (the bidder, or the seller withdrawing) is not told about their own action.
CREATE FUNCTION notify_auction (target bigint, event_kind notification_kind, event_ref text, actor bigint DEFAULT NULL) RETURNS void
LANGUAGE plpgsql AS $$
DECLARE event_id bigint;
BEGIN
  INSERT INTO event (reference, kind, summary, listing_id)
    VALUES (event_ref, event_kind, event_kind::text, target)
  ON CONFLICT (reference)
    DO NOTHING
  RETURNING id INTO event_id;
  IF event_id IS NULL AND event_kind = 'ending' THEN
    SELECT id INTO event_id FROM event WHERE reference = event_ref;
  ELSIF event_id IS NULL THEN
    RETURN;
  END IF;
  INSERT INTO notification (recipient_id, event_id)
  SELECT recipients.user_id, event_id
  FROM (
    SELECT seller_id AS user_id FROM listing_owner WHERE listing_id = target
    UNION
    SELECT bidder_id FROM bid WHERE listing_id = target
    UNION
    SELECT f.user_id FROM auction_follow f
      JOIN notification_settings s ON s.user_id = f.user_id
    WHERE f.listing_id = target
      AND CASE event_kind
      WHEN 'new_bid' THEN s.follow_bid
      WHEN 'ending' THEN s.follow_ending
      WHEN 'ended' THEN s.follow_ended
      WHEN 'deleted' THEN s.follow_deleted
      WHEN 'stopped' THEN s.follow_stopped
      WHEN 'winner' THEN s.follow_winner
      ELSE TRUE
      END) recipients
    JOIN user_account u ON u.id = recipients.user_id
  WHERE u.state <> 'closed' AND u.id IS DISTINCT FROM actor
  ON CONFLICT DO NOTHING;
END
$$;

-- For tables where rows should never be changed or deleted.
CREATE FUNCTION reject_change () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  RAISE EXCEPTION '% cannot be changed by %', TG_TABLE_NAME, TG_OP;
END
$$;

CREATE TRIGGER immutable_bid BEFORE UPDATE OR DELETE ON bid FOR EACH ROW EXECUTE FUNCTION reject_change ();

CREATE TRIGGER immutable_movement BEFORE UPDATE OR DELETE ON credit_movement
  FOR EACH ROW EXECUTE FUNCTION reject_change ();

CREATE TRIGGER immutable_purchase BEFORE UPDATE OR DELETE ON purchase
  FOR EACH ROW EXECUTE FUNCTION reject_change ();

CREATE TRIGGER immutable_moderation BEFORE UPDATE OR DELETE ON moderation_action
  FOR EACH ROW EXECUTE FUNCTION reject_change ();

CREATE TRIGGER immutable_variant BEFORE UPDATE OF item_id, edition ON item_variant
  FOR EACH ROW EXECUTE FUNCTION reject_change ();

CREATE FUNCTION check_notification_read_time () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.read_at < (SELECT created_at FROM event WHERE id = NEW.event_id) THEN
    RAISE EXCEPTION 'Notification cannot be read before its event' USING ERRCODE = '23514';
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER notification_read_guard BEFORE INSERT OR UPDATE OF read_at, event_id ON notification
  FOR EACH ROW EXECUTE FUNCTION check_notification_read_time ();

CREATE TRIGGER immutable_event_time BEFORE UPDATE OF created_at ON event
  FOR EACH ROW EXECUTE FUNCTION reject_change ();

CREATE FUNCTION create_notification_settings () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO notification_settings (user_id) VALUES (NEW.id);
  RETURN NEW;
END
$$;

CREATE TRIGGER account_settings AFTER INSERT ON user_account
  FOR EACH ROW EXECUTE FUNCTION create_notification_settings ();

CREATE TRIGGER prevent_settings_delete BEFORE DELETE ON notification_settings
  FOR EACH ROW EXECUTE FUNCTION reject_change ();

-- Every password change keeps the old hash. Closing an account clears the password, so its history goes too.
CREATE FUNCTION record_password_history () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.password_hash IS NULL THEN
    DELETE FROM password_history WHERE user_id = NEW.id;
  ELSIF OLD.password_hash IS NOT NULL THEN
    INSERT INTO password_history (user_id, password_hash) VALUES (OLD.id, OLD.password_hash);
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER password_history_update AFTER UPDATE OF password_hash ON user_account
  FOR EACH ROW WHEN (OLD.password_hash IS DISTINCT FROM NEW.password_hash) EXECUTE FUNCTION record_password_history ();

CREATE INDEX password_history_user ON password_history (user_id);

-- No loops in the category tree.
CREATE FUNCTION check_category () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.parent_id IS NOT NULL AND EXISTS (
    WITH RECURSIVE ancestors AS (
      SELECT id, parent_id FROM category WHERE id = NEW.parent_id
      UNION ALL
      SELECT c.id, c.parent_id FROM category c
        JOIN ancestors a ON c.id = a.parent_id
    )
    SELECT 1 FROM ancestors WHERE id = NEW.id) THEN
    RAISE EXCEPTION 'Category cycle';
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER category_guard BEFORE INSERT OR UPDATE OF parent_id ON category
  FOR EACH ROW EXECUTE FUNCTION check_category ();

-- Item instance checks (owner, float, seed and Steam ids).
CREATE FUNCTION check_item_instance () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE account_state_value account_state; definition item;
BEGIN
  -- The item's identity isn't allowed to change.
  IF TG_OP = 'UPDATE'
      AND ROW (NEW.user_id, NEW.variant_id, NEW.origin, NEW.float_value, NEW.pattern_seed)
        IS DISTINCT FROM ROW (OLD.user_id, OLD.variant_id, OLD.origin, OLD.float_value, OLD.pattern_seed) THEN
    RAISE EXCEPTION 'Item identity cannot change';
  END IF;
  -- The float and pattern should be valid.
  IF TG_OP = 'INSERT' AND (NEW.float_value IS NOT NULL OR NEW.pattern_seed IS NOT NULL) THEN
    SELECT d.* INTO definition FROM item_variant v
      JOIN item d ON d.id = v.item_id
    WHERE v.id = NEW.variant_id;
    IF NEW.float_value IS NOT NULL AND (definition.min_float IS NULL OR NEW.float_value NOT BETWEEN definition.min_float AND definition.max_float) THEN
      RAISE EXCEPTION 'Invalid float or not applicable';
    END IF;
    IF NEW.pattern_seed IS NOT NULL AND NOT EXISTS (
      SELECT 1
      FROM get_category_ancestors (definition.category_id) p
      WHERE (p.code IN ('weapon', 'knife', 'glove') AND NEW.pattern_seed <= 1000) OR p.code = 'charm') THEN
      RAISE EXCEPTION 'Invalid pattern or not applicable';
    END IF;
  END IF;
  -- If the owner's account is not closed and the item came from Steam,
  -- it should have both source_identity and asset_identifier.
  SELECT state INTO account_state_value FROM user_account WHERE id = NEW.user_id;
  IF NEW.origin = 'steam' AND account_state_value <> 'closed' AND (NEW.source_identity IS NULL OR NEW.asset_identifier IS NULL) THEN
    RAISE EXCEPTION 'Steam items need a source identity and asset identifier';
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER instance_guard BEFORE INSERT OR UPDATE ON item_instance
  FOR EACH ROW EXECUTE FUNCTION check_item_instance ();

-- Sealed snapshots are frozen (closing the account can still clear name tag/inspect link).
CREATE FUNCTION check_item_snapshot () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE edition special_variant;
BEGIN
  -- Snapshots cannot be deleted.
  IF TG_OP = 'DELETE' THEN
    RAISE EXCEPTION 'Snapshots cannot be deleted';
  END IF;
  -- Find the item edition to check its counter.
  SELECT v.edition INTO edition FROM item_instance i
    JOIN item_variant v ON v.id = i.variant_id
  WHERE i.id = NEW.instance_id;
  -- Can't move a snapshot to another item, and sealed ones can't change.
  IF TG_OP = 'UPDATE' THEN
    IF NEW.instance_id <> OLD.instance_id OR NEW.id <> OLD.id THEN
      RAISE EXCEPTION 'Snapshot identity cannot change';
    END IF;
    IF OLD.sealed_at IS NOT NULL THEN
      -- A closed account can have its name tag and inspect link cleared.
      IF EXISTS (
        SELECT 1 FROM item_instance i
          JOIN user_account u ON u.id = i.user_id
        WHERE i.id = OLD.instance_id
          AND u.state = 'closed')
        AND NEW.inspect_link IS NULL
        AND NEW.custom_name IS NULL
        AND (to_jsonb (NEW) - 'inspect_link' - 'custom_name') =
          (to_jsonb (OLD) - 'inspect_link' - 'custom_name') THEN
        RETURN NEW;
      END IF;
      RAISE EXCEPTION 'A sealed snapshot cannot change';
    END IF;
  END IF;
  IF NEW.counter IS NOT NULL AND edition <> 'stattrak' THEN
    RAISE EXCEPTION 'Counter requires a StatTrak item';
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER snapshot_guard BEFORE INSERT OR UPDATE OR DELETE ON item_snapshot
  FOR EACH ROW EXECUTE FUNCTION check_item_snapshot ();

-- Check a sticker/charm/patch can actually go on the item.
CREATE FUNCTION check_attachment () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE host_category bigint; slots integer; attached_kind attachment_kind;
  target_snapshot_id bigint;
BEGIN
  -- Decide which snapshot to consider.
  IF TG_OP = 'DELETE' THEN
    target_snapshot_id := OLD.snapshot_id;
  ELSE
    target_snapshot_id := NEW.snapshot_id;
  END IF;

  -- Lock the snapshot. Sealed ones are off limits, unless it's a fresh copy with no listing yet.
  PERFORM 1 FROM item_snapshot
  WHERE id = target_snapshot_id
    AND (sealed_at IS NULL
      OR (TG_OP = 'INSERT'
        AND NOT EXISTS (
          SELECT 1 FROM listing WHERE snapshot_id = item_snapshot.id)))
  FOR UPDATE;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Snapshot is already sealed';
  END IF;
  -- Delete needs no further checks.
  IF TG_OP = 'DELETE' THEN
    RETURN OLD;
  END IF;
  IF TG_OP = 'UPDATE' AND NEW.snapshot_id <> OLD.snapshot_id THEN
    RAISE EXCEPTION 'Attachment snapshot cannot change';
  END IF;
  -- Get the attachment kind and host item category.
  SELECT c.attachment_kind INTO attached_kind FROM item_variant v
    JOIN item d ON d.id = v.item_id
    JOIN category c ON c.id = d.category_id
  WHERE v.id = NEW.variant_id;
  SELECT d.category_id INTO host_category FROM item_snapshot o
    JOIN item_instance i ON i.id = o.instance_id
    JOIN item_variant v ON v.id = i.variant_id
    JOIN item d ON d.id = v.item_id
  WHERE o.id = NEW.snapshot_id;
  -- Slot limit from the closest category that has a rule.
  SELECT r.slot_count INTO slots
  FROM get_category_ancestors (host_category) p
  JOIN attachment_rule r ON r.category_id = p.id
  WHERE r.kind = attached_kind
  ORDER BY p.depth
  LIMIT 1;
  -- Can it fit?
  IF slots IS NULL THEN
    RAISE EXCEPTION 'Invalid attachment';
  END IF;
  IF (
    SELECT count(*) FROM attachment a
      JOIN item_variant v ON v.id = a.variant_id
      JOIN item d ON d.id = v.item_id
      JOIN category c ON c.id = d.category_id
    WHERE a.snapshot_id = NEW.snapshot_id AND a.id <> NEW.id AND c.attachment_kind = attached_kind) >= slots THEN
    RAISE EXCEPTION 'No free attachment slot';
  END IF;
  -- Each kind only uses some of the fields (patches use none).
  IF attached_kind = 'patch' AND (NEW.wear IS NOT NULL OR NEW.pattern_seed IS NOT NULL OR NEW.offset_x IS NOT NULL OR NEW.offset_y IS NOT NULL OR NEW.offset_z IS NOT NULL OR NEW.rotation IS NOT NULL OR NEW.scale IS NOT NULL) THEN
    RAISE EXCEPTION 'Patches cannot have wear, pattern or placement adjustments';
  ELSIF attached_kind = 'sticker' AND NEW.pattern_seed IS NOT NULL THEN
    RAISE EXCEPTION 'Stickers cannot have a pattern seed';
  ELSIF attached_kind = 'charm' AND NEW.wear IS NOT NULL THEN
    RAISE EXCEPTION 'Charms cannot have wear';
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER attachment_guard BEFORE INSERT OR UPDATE OR DELETE ON attachment
  FOR EACH ROW EXECUTE FUNCTION check_attachment ();

-- Is the sealed copy still the same as the item right now? (name, name tag, attachments)
CREATE FUNCTION snapshot_matches_current (sealed_snapshot_id bigint) RETURNS boolean LANGUAGE sql AS $$
  SELECT EXISTS (
      SELECT 1 FROM item_snapshot a
        JOIN item_snapshot b ON b.instance_id = a.instance_id
      WHERE a.id = sealed_snapshot_id
        AND b.sealed_at IS NULL
        AND ROW (a.observed_name, a.custom_name) IS NOT DISTINCT FROM ROW (b.observed_name, b.custom_name)
        AND COALESCE((
          SELECT jsonb_agg(to_jsonb (t) - 'id' - 'snapshot_id' ORDER BY attachment_index)
          FROM attachment t WHERE snapshot_id = a.id), '[]'::jsonb)
          = COALESCE((
          SELECT jsonb_agg(to_jsonb (t) - 'id' - 'snapshot_id' ORDER BY attachment_index)
          FROM attachment t WHERE snapshot_id = b.id), '[]'::jsonb))
$$;

-- New listings need a sealed snapshot, an active owner and an available item.
CREATE FUNCTION check_listing_insert () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE owner_id bigint; owned_instance bigint;
BEGIN
  -- Find the owner and item from the sealed snapshot.
  SELECT i.user_id, i.id INTO owner_id, owned_instance
  FROM item_snapshot o JOIN item_instance i ON i.id = o.instance_id
  WHERE o.id = NEW.snapshot_id AND o.sealed_at IS NOT NULL;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Listing needs a sealed snapshot';
  END IF;
  -- Lock the item while checking availability and sale history.
  PERFORM 1 FROM item_instance WHERE id = owned_instance FOR UPDATE;
  IF NOT (SELECT available FROM item_instance WHERE id = owned_instance) OR EXISTS (
      SELECT 1 FROM listing l
        JOIN item_snapshot o ON o.id = l.snapshot_id
        JOIN purchase p ON p.listing_id = l.id
      WHERE o.instance_id = owned_instance) THEN
    RAISE EXCEPTION 'Item is unavailable or already sold';
  END IF;
  PERFORM require_active_account (owner_id);
  IF NEW.state <> 'draft' THEN
    RAISE EXCEPTION 'Create a draft before publishing';
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER listing_insert_guard BEFORE INSERT ON listing
  FOR EACH ROW EXECUTE FUNCTION check_listing_insert ();

-- All the listing update rules (publish, edit, extend, redact, delete, end).
CREATE FUNCTION check_listing_update () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE owner_id bigint; owned_instance bigint; details_changed boolean;
BEGIN
  -- Keep the listing identity and snapshot fixed.
  IF NEW.id <> OLD.id OR NEW.snapshot_id <> OLD.snapshot_id OR NEW.created_at <> OLD.created_at THEN
    RAISE EXCEPTION 'Listing identity and snapshot cannot change';
  END IF;
  SELECT i.user_id, i.id INTO owner_id, owned_instance
  FROM item_snapshot o JOIN item_instance i ON i.id = o.instance_id
  WHERE o.id = OLD.snapshot_id;
  -- Lock the item so its listings cannot be changed at the same time.
  PERFORM 1 FROM item_instance WHERE id = owned_instance FOR UPDATE;
  -- Ended/stopped listings stay closed, and no switching auction/fixed price after posting.
  IF OLD.state IN ('ended', 'stopped') AND NEW.state <> OLD.state THEN
    RAISE EXCEPTION 'A finished listing cannot reopen';
  END IF;
  IF OLD.state <> 'draft' AND NEW.kind <> OLD.kind THEN
    RAISE EXCEPTION 'Posted listing kind cannot change';
  END IF;
  IF NEW.state = 'active' THEN
    PERFORM require_active_account (owner_id);
  END IF;
  -- After posting, the deadline only moves when a late bid adds 30 min (once per bid).
  IF OLD.state <> 'draft' AND NEW.deadline IS DISTINCT FROM OLD.deadline THEN
    IF (OLD.kind = 'auction' AND OLD.state = 'active' AND NEW.state = 'active'
        AND NEW.deadline = OLD.deadline + interval '30 minutes'
        AND EXISTS (
          SELECT 1 FROM bid WHERE listing_id = OLD.id
            AND placed_at BETWEEN OLD.deadline - interval '15 minutes' AND OLD.deadline)) IS NOT TRUE THEN
      RAISE EXCEPTION 'Posted deadline can only be extended by a late bid';
    END IF;
  END IF;

  -- Redacting can only touch the title and description.
  details_changed := ROW (NEW.title, NEW.description, NEW.price) IS DISTINCT FROM ROW (OLD.title, OLD.description, OLD.price);
  IF NEW.redacted_at IS DISTINCT FROM OLD.redacted_at THEN
    IF NEW.redacted_at IS NULL OR
        (to_jsonb (NEW) - 'title' - 'description' - 'redacted_at') IS DISTINCT FROM
        (to_jsonb (OLD) - 'title' - 'description' - 'redacted_at') THEN
      RAISE EXCEPTION 'Redaction can only change listing text';
    END IF;
  ELSIF details_changed THEN
    -- No more edits once someone bids/buys or the auction is over.
    IF OLD.state NOT IN ('draft', 'active') OR
        (OLD.kind = 'auction' AND OLD.state = 'active' AND OLD.deadline <= clock_timestamp()) OR
        EXISTS (SELECT 1 FROM bid WHERE listing_id = OLD.id) OR
        EXISTS (SELECT 1 FROM purchase WHERE listing_id = OLD.id) THEN
      RAISE EXCEPTION 'Listing cannot be edited';
    END IF;
  END IF;
  -- Listings with bids cannot be deleted, and deletion cannot be undone.
  IF NEW.deleted_at IS DISTINCT FROM OLD.deleted_at AND EXISTS (
      SELECT 1 FROM bid WHERE listing_id = NEW.id) THEN
    RAISE EXCEPTION 'Listings with bids cannot be deleted';
  END IF;
  IF OLD.deleted_at IS NOT NULL AND NEW.deleted_at IS DISTINCT FROM OLD.deleted_at THEN
    RAISE EXCEPTION 'Deletion cannot be reversed';
  END IF;
  -- Publishing: item still available, not on sale elsewhere, and unchanged since the draft.
  IF NEW.state = 'active' AND OLD.state = 'draft' THEN
    IF NOT (SELECT available FROM item_instance WHERE id = owned_instance) OR EXISTS (
        SELECT 1 FROM listing l JOIN item_snapshot o ON o.id = l.snapshot_id
        WHERE o.instance_id = owned_instance AND l.id <> NEW.id
          AND (l.state = 'active' OR EXISTS (SELECT 1 FROM purchase p WHERE p.listing_id = l.id))) THEN
      RAISE EXCEPTION 'Item is unavailable, already listed or sold';
    END IF;
    IF NOT snapshot_matches_current (NEW.snapshot_id) THEN
      RAISE EXCEPTION 'Item changed; create a new draft';
    END IF;
    IF NEW.kind = 'auction' AND NEW.deadline <= clock_timestamp() THEN
      RAISE EXCEPTION 'Auction deadline must be in the future';
    END IF;
    NEW.published_at := clock_timestamp();
  END IF;
  IF NEW.state = 'active' AND NEW.deleted_at IS NOT NULL THEN
    RAISE EXCEPTION 'Deleted listing cannot be active';
  END IF;
  -- An auction with bids must have a purchase before it ends.
  IF NEW.state = 'ended' AND OLD.state = 'active' AND EXISTS (
      SELECT 1 FROM bid WHERE listing_id = NEW.id) AND NOT EXISTS (
      SELECT 1 FROM purchase WHERE listing_id = NEW.id) THEN
    RAISE EXCEPTION 'Award the winning bid before ending';
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER listing_guard BEFORE UPDATE ON listing
  FOR EACH ROW EXECUTE FUNCTION check_listing_update ();

-- Tell auction participants when an auction is deleted, ends or is stopped.
CREATE FUNCTION notify_listing_change () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.kind = 'auction' THEN
    IF NEW.deleted_at IS NOT NULL AND OLD.deleted_at IS NULL THEN
      PERFORM notify_auction (NEW.id, 'deleted', 'deleted:' || NEW.id,
        (SELECT seller_id FROM listing_owner WHERE listing_id = NEW.id));
    ELSIF NEW.state <> OLD.state AND NEW.state IN ('ended', 'stopped') THEN
      PERFORM notify_auction (NEW.id, NEW.state::text::notification_kind, NEW.state || ':' || NEW.id);
    END IF;
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER listing_notification AFTER UPDATE OF state, deleted_at ON listing
  FOR EACH ROW EXECUTE FUNCTION notify_listing_change ();

-- Bid rules: auction open, not your own, not already leading, +1 over the top bid, enough credit.
CREATE FUNCTION check_bid () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE sale listing; top_bid bid; seller bigint;
BEGIN
  -- Lock the auction while checking the bid.
  SELECT * INTO sale FROM listing WHERE id = NEW.listing_id FOR UPDATE;
  SELECT seller_id INTO seller FROM listing_owner WHERE listing_id = sale.id;
  PERFORM require_active_account (NEW.bidder_id);
  PERFORM require_active_account (seller);
  -- Check that the auction is open and the seller is not bidding.
  IF sale.kind <> 'auction' OR sale.state <> 'active' OR sale.deadline <= clock_timestamp() THEN
    RAISE EXCEPTION 'Auction is not accepting bids';
  END IF;
  IF seller = NEW.bidder_id THEN
    RAISE EXCEPTION 'Seller cannot bid';
  END IF;
  -- Check the current leader and minimum bid.
  SELECT * INTO top_bid FROM leading_bid WHERE listing_id = sale.id;
  IF top_bid.bidder_id = NEW.bidder_id AND NOT NEW.automatic THEN
    RAISE EXCEPTION 'Leading bidder cannot bid again';
  END IF;
  IF NEW.amount < COALESCE(top_bid.amount + 1, sale.price) THEN
    RAISE EXCEPTION 'Bid is below the minimum';
  END IF;
  -- Credit held by your other leading bids doesn't count.
  IF get_available_credit (NEW.bidder_id, sale.id) < NEW.amount THEN
    RAISE EXCEPTION 'Insufficient available credit';
  END IF;
  IF NEW.automatic AND NOT EXISTS (
    SELECT 1 FROM automatic_bid_limit
    WHERE listing_id = NEW.listing_id AND bidder_id = NEW.bidder_id AND maximum_amount >= NEW.amount
  ) THEN
    RAISE EXCEPTION 'Bid exceeds the automatic bid limit';
  END IF;
  NEW.placed_at := clock_timestamp();
  RETURN NEW;
END
$$;

CREATE TRIGGER bid_guard BEFORE INSERT ON bid FOR EACH ROW EXECUTE FUNCTION check_bid ();

-- A bid in the last 15 minutes adds 30 minutes to the deadline (BR.104).
CREATE FUNCTION extend_auction () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  UPDATE listing
  SET deadline = deadline + interval '30 minutes'
  WHERE id = NEW.listing_id
    AND deadline - NEW.placed_at <= interval '15 minutes';
  PERFORM notify_auction (NEW.listing_id, 'new_bid', 'bid:' || NEW.id, NEW.bidder_id);
  RETURN NEW;
END
$$;

CREATE TRIGGER bid_extension AFTER INSERT ON bid FOR EACH ROW EXECUTE FUNCTION extend_auction ();

-- A purchase must match the winning bid or the asking price.
CREATE FUNCTION check_purchase () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE sale listing; seller bigint; winner bid;
BEGIN
  SELECT * INTO sale FROM listing WHERE id = NEW.listing_id FOR UPDATE;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Unknown listing';
  END IF;
  SELECT seller_id INTO seller FROM listing_owner WHERE listing_id = sale.id;
  -- Lock buyer and seller always in the same order (avoids deadlocks).
  PERFORM 1 FROM user_account WHERE id IN (NEW.buyer_id, seller)
  ORDER BY id
  FOR UPDATE;
  PERFORM require_active_account (NEW.buyer_id);
  PERFORM require_active_account (seller);
  -- The listing must be active and the buyer cannot be its seller.
  IF sale.state <> 'active' OR sale.deleted_at IS NOT NULL OR seller = NEW.buyer_id THEN
    RAISE EXCEPTION 'Listing cannot be purchased';
  END IF;
  -- The listed instance must still be available.
  IF NOT (
    SELECT i.available
    FROM item_snapshot s
    JOIN item_instance i ON i.id = s.instance_id
    WHERE s.id = sale.snapshot_id
    FOR UPDATE OF i
  ) THEN
    RAISE EXCEPTION 'Item is unavailable';
  END IF;
  -- Match the purchase to the winning bid or asking price.
  IF sale.kind = 'auction' THEN
    SELECT * INTO winner FROM leading_bid WHERE listing_id = sale.id;
    IF sale.deadline > clock_timestamp() OR winner.id IS NULL OR NEW.winning_bid_id IS DISTINCT FROM winner.id OR NEW.buyer_id <> winner.bidder_id OR NEW.amount <> winner.amount THEN
      RAISE EXCEPTION 'Purchase must match the winning bid';
    END IF;
  ELSIF NEW.amount <> sale.price OR NEW.winning_bid_id IS NOT NULL THEN
    RAISE EXCEPTION 'Purchase must match the asking price';
  END IF;
  -- The winning bid was already holding this credit, so don't count it against them.
  IF get_available_credit (NEW.buyer_id, sale.id) < NEW.amount THEN
    RAISE EXCEPTION 'Insufficient available credit';
  END IF;
  NEW.created_at := clock_timestamp();
  RETURN NEW;
END
$$;

CREATE TRIGGER purchase_guard BEFORE INSERT ON purchase FOR EACH ROW EXECUTE FUNCTION check_purchase ();

-- After a purchase: move the credit, give the buyer their own copy, end the listing.
CREATE FUNCTION settle_purchase () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE original record; current_copy bigint;
BEGIN
  SELECT i.*, l.snapshot_id AS sealed_snapshot_id INTO original FROM listing l
    JOIN item_snapshot s ON s.id = l.snapshot_id
    JOIN item_instance i ON i.id = s.instance_id
  WHERE l.id = NEW.listing_id;
  -- Take credit from the buyer and give it to the seller.
  INSERT INTO credit_movement (user_id, purchase_id, amount, kind)
  VALUES
    (NEW.buyer_id, NEW.id, - NEW.amount, 'purchase_debit'),
    (original.user_id, NEW.id, NEW.amount, 'purchase_credit');
  -- Give the buyer a copy and keep the seller's item for history.
  INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
    VALUES (NEW.buyer_id, original.variant_id, original.float_value, original.pattern_seed)
  RETURNING id INTO current_copy;
  PERFORM copy_snapshot (original.sealed_snapshot_id, current_copy, FALSE);
  -- The seller's item stays (for history) but can't be sold again.
  UPDATE item_instance
  SET available = FALSE
  WHERE id = original.id;
  UPDATE listing
  SET state = 'ended', ended_at = clock_timestamp()
  WHERE id = NEW.listing_id;
  IF NEW.winning_bid_id IS NOT NULL THEN
    PERFORM notify_auction (NEW.listing_id, 'winner', 'winner:' || NEW.listing_id);
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER purchase_settlement AFTER INSERT ON purchase
  FOR EACH ROW EXECUTE FUNCTION settle_purchase ();

-- Tell the buyer and the seller that the sale went through.
CREATE FUNCTION notify_purchase () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE notice bigint;
BEGIN
  INSERT INTO event (reference, kind, summary, purchase_id)
    VALUES ('purchase:' || NEW.id, 'purchase', 'Sale completed', NEW.id)
  RETURNING id INTO notice;
  INSERT INTO notification (recipient_id, event_id)
  SELECT NEW.buyer_id, notice
  UNION
  SELECT seller_id, notice FROM listing_owner WHERE listing_id = NEW.listing_id;
  RETURN NEW;
END
$$;

CREATE TRIGGER purchase_notification AFTER INSERT ON purchase
  FOR EACH ROW EXECUTE FUNCTION notify_purchase ();

-- Top-ups need an active account, purchase movements have to match the purchase.
CREATE FUNCTION check_credit_movement () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE agreement purchase; seller bigint;
BEGIN
  IF NEW.kind = 'top_up' THEN
    PERFORM require_active_account (NEW.user_id);
    RETURN NEW;
  END IF;
  SELECT * INTO agreement FROM purchase WHERE id = NEW.purchase_id;
  SELECT seller_id INTO seller FROM listing_owner WHERE listing_id = agreement.listing_id;
  IF (NEW.kind = 'purchase_debit' AND (NEW.user_id <> agreement.buyer_id OR NEW.amount <> - agreement.amount)) OR (NEW.kind = 'purchase_credit' AND (NEW.user_id <> seller OR NEW.amount <> agreement.amount)) THEN
    RAISE EXCEPTION 'Credit movement does not match purchase';
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER movement_guard BEFORE INSERT ON credit_movement
  FOR EACH ROW EXECUTE FUNCTION check_credit_movement ();

-- Purchase existence and valid redaction comments are enforced by table constraints.
CREATE FUNCTION check_seller_rating () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.purchase_id <> OLD.purchase_id OR NEW.score <> OLD.score
      OR NEW.created_at <> OLD.created_at OR NEW.redacted_at IS NULL THEN
    RAISE EXCEPTION 'Only redaction is allowed';
  END IF;
  RETURN NEW;
END
$$;

CREATE TRIGGER rating_guard BEFORE UPDATE ON seller_rating
  FOR EACH ROW EXECUTE FUNCTION check_seller_rating ();

CREATE TRIGGER immutable_rating BEFORE DELETE ON seller_rating
  FOR EACH ROW EXECUTE FUNCTION reject_change ();

-- Only active users can follow, and only published auctions that weren't deleted.
CREATE FUNCTION check_auction_follow () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  PERFORM 1 FROM listing WHERE id = NEW.listing_id
    AND kind = 'auction'
    AND state <> 'draft'
    AND deleted_at IS NULL;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Listing cannot be followed';
  END IF;
  PERFORM require_active_account (NEW.user_id);
  RETURN NEW;
END
$$;

CREATE TRIGGER follow_guard BEFORE INSERT ON auction_follow
  FOR EACH ROW EXECUTE FUNCTION check_auction_follow ();

-- Search text, weighted: item name (A), catalogue data (B), title (C), description (D).
CREATE FUNCTION build_listing_search_document (target_snapshot bigint, listing_title text, listing_description text)
  RETURNS tsvector LANGUAGE sql AS $$
  SELECT setweight(to_tsvector('simple', o.observed_name), 'A')
    || setweight(to_tsvector('simple', concat_ws(' ', d.name,
      (SELECT string_agg(p.name, ' ') FROM get_category_ancestors (d.category_id) p),
      (SELECT c.name FROM collection c WHERE c.id = d.collection_id))), 'B')
    || setweight(to_tsvector('simple', COALESCE(listing_title, '')), 'C')
    || setweight(to_tsvector('simple', COALESCE(listing_description, '')), 'D')
  FROM item_snapshot o
    JOIN item_instance i ON i.id = o.instance_id
    JOIN item_variant v ON v.id = i.variant_id
    JOIN item d ON d.id = v.item_id
  WHERE o.id = target_snapshot
$$;

CREATE FUNCTION update_listing_search_document () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO listing_search (listing_id, search_document)
    VALUES (NEW.id, build_listing_search_document (NEW.snapshot_id, NEW.title, NEW.description))
  ON CONFLICT (listing_id) DO UPDATE SET search_document = EXCLUDED.search_document;
  RETURN NEW;
END
$$;

CREATE TRIGGER listing_search_update AFTER INSERT OR UPDATE OF snapshot_id, title, description ON listing
  FOR EACH ROW EXECUTE FUNCTION update_listing_search_document ();

-- Wake connected listing feeds after commit, carrying only the affected listing ID.
CREATE FUNCTION notify_listing_feed () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE target bigint;
BEGIN
  IF TG_TABLE_NAME = 'listing' THEN
    IF TG_OP = 'DELETE' THEN target := OLD.id;
    ELSE target := NEW.id;
    END IF;
  ELSE
    IF TG_OP = 'DELETE' THEN target := OLD.listing_id;
    ELSE target := NEW.listing_id;
    END IF;
  END IF;
  PERFORM pg_notify ('openfloat_listing_changed', target::text);
  RETURN NULL;
END
$$;

CREATE TRIGGER listing_feed_change AFTER UPDATE OR DELETE ON listing
  FOR EACH ROW EXECUTE FUNCTION notify_listing_feed ();

CREATE TRIGGER listing_feed_bid AFTER INSERT ON bid
  FOR EACH ROW EXECUTE FUNCTION notify_listing_feed ();

CREATE TRIGGER listing_feed_follow AFTER INSERT OR DELETE ON auction_follow
  FOR EACH ROW EXECUTE FUNCTION notify_listing_feed ();

CREATE OR REPLACE FUNCTION notify_notification_feed () RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  PERFORM pg_notify ('openfloat_notification_changed', NEW.recipient_id::text);
  RETURN NULL;
END
$$;

CREATE OR REPLACE TRIGGER notification_feed_change AFTER INSERT OR UPDATE OF read_at ON notification
  FOR EACH ROW EXECUTE FUNCTION notify_notification_feed ();

-- Does this listing, at this price, satisfy the alert? Used by the trigger below and by the price alerts page,
-- so both apply the same rules. The alert owner's own listings never match.
CREATE FUNCTION price_alert_matches (alert price_alert, target bigint, asking numeric) RETURNS boolean
LANGUAGE sql STABLE AS $$
  SELECT EXISTS (
    SELECT 1 FROM listing l
      JOIN item_snapshot s ON s.id = l.snapshot_id
      JOIN item_instance i ON i.id = s.instance_id
      JOIN item_variant v ON v.id = i.variant_id
    WHERE l.id = target
      AND v.item_id = alert.item_id
      AND i.user_id <> alert.user_id
      AND asking <= alert.max_price
      AND (alert.edition IS NULL OR v.edition = alert.edition)
      AND (alert.kind IS NULL OR l.kind = alert.kind)
      AND (alert.min_float IS NULL OR i.float_value >= alert.min_float)
      AND (alert.max_float IS NULL OR i.float_value <= alert.max_float)
      AND (alert.pattern_seed IS NULL OR i.pattern_seed = alert.pattern_seed))
$$;

-- When a listing goes on sale, or its price drops, notify every active user with a matching alert.
-- One notification per user and listing, even if several of their alerts match or the price drops again.
CREATE FUNCTION notify_price_alerts () RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE recipient bigint; notice bigint;
BEGIN
  FOR recipient IN
    SELECT DISTINCT a.user_id FROM price_alert a
      JOIN user_account u ON u.id = a.user_id
    WHERE u.state = 'active'
      AND a.item_id = (
        SELECT v.item_id FROM item_snapshot s
          JOIN item_instance i ON i.id = s.instance_id
          JOIN item_variant v ON v.id = i.variant_id
        WHERE s.id = NEW.snapshot_id)
      AND price_alert_matches (a, NEW.id, NEW.price)
  LOOP
    notice := NULL;
    INSERT INTO event (reference, kind, summary, listing_id)
      VALUES ('price_alert:' || recipient || ':' || NEW.id, 'price_alert', 'Price alert', NEW.id)
    ON CONFLICT (reference) DO NOTHING
    RETURNING id INTO notice;
    IF notice IS NOT NULL THEN
      INSERT INTO notification (recipient_id, event_id) VALUES (recipient, notice);
    END IF;
  END LOOP;
  RETURN NULL;
END
$$;

-- Bids only raise an auction's price, so publishing and price cuts are the only moments a new match can appear.
CREATE TRIGGER listing_price_alert AFTER UPDATE OF state, price ON listing
  FOR EACH ROW
  WHEN (NEW.state = 'active' AND NEW.deleted_at IS NULL AND (OLD.state <> 'active' OR NEW.price < OLD.price))
  EXECUTE FUNCTION notify_price_alerts ();

-- Indexes IDX01 to IDX04 (see A6).
CREATE INDEX listing_deadline_idx ON listing (deadline, id)
WHERE kind = 'auction' AND state = 'active';

CREATE INDEX bidder_history_idx ON bid (bidder_id, placed_at DESC);

CREATE INDEX credit_history_idx ON credit_movement (user_id, created_at DESC);

CREATE INDEX listing_search_idx ON listing_search USING gin (search_document);
-- Functions Laravel calls for the A6 transactions. Laravel passes the logged-in
-- user's id and sets the isolation level from the card.
SET search_path TO lbaw2621, public;

-- TRAN01. Registration. Laravel hashes the password before calling this.
CREATE FUNCTION register_account (address text, name text, password text) RETURNS bigint
LANGUAGE sql AS $$
  INSERT INTO user_account (email, display_name, password_hash)
    VALUES (lower(btrim(address)), name, password)
  RETURNING id
$$;

-- TRAN02. Admin creates an account, the user sets their password from a link.
CREATE FUNCTION invite_account (admin bigint, address text, name text, password text, token text, expiry_seconds integer)
  RETURNS bigint LANGUAGE plpgsql AS $$
DECLARE result bigint;
BEGIN
  IF NOT EXISTS (SELECT 1 FROM administrator WHERE id = admin) THEN
    RAISE EXCEPTION 'Administrator required';
  END IF;
  INSERT INTO user_account (email, display_name, password_hash, state, reset_token_hash, reset_expires_at)
    VALUES (lower(btrim(address)), name, password, 'invited', token, clock_timestamp() + make_interval(secs => expiry_seconds))
  RETURNING id INTO result;
  INSERT INTO moderation_action (administrator_id, kind, reason, user_id)
    VALUES (admin, 'create_user', 'Account created with password setup link', result);
  RETURN result;
END
$$;

-- Password setup/reset. The token only works once.
CREATE FUNCTION set_password (target bigint, token text, password text) RETURNS void
LANGUAGE plpgsql AS $$
BEGIN
  UPDATE user_account
  SET password_hash = password, remember_token = NULL, reset_token_hash = NULL, reset_expires_at = NULL,
    state = CASE WHEN state = 'invited' THEN 'active'::account_state ELSE state END
  WHERE id = target
    AND state <> 'closed'
    AND reset_token_hash = token
    AND reset_expires_at > clock_timestamp();
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Invalid or expired password token';
  END IF;
END
$$;

-- Top up credit (just for testing, no real payments).
CREATE FUNCTION top_up_credit (actor bigint, value credit) RETURNS bigint LANGUAGE sql AS $$
  INSERT INTO credit_movement (user_id, amount, kind) VALUES (actor, value, 'top_up')
  RETURNING id
$$;

-- Copy mutable properties and attachments. Ownership is supplied by the caller,
-- and the immutable item facts (think float, etc.) stay on the instance.
CREATE FUNCTION copy_snapshot (source bigint, instance bigint, sealed boolean) RETURNS bigint
LANGUAGE plpgsql AS $$
DECLARE result bigint;
BEGIN
  -- Copy the item properties and seal the copy if requested.
  INSERT INTO item_snapshot (instance_id, observed_name, recorded_at, sealed_at, custom_name,
    counter, tradable, marketable, tradable_after, inspect_link)
  SELECT instance, observed_name, clock_timestamp(),
    CASE WHEN sealed THEN clock_timestamp() END,
    custom_name, counter,
    CASE WHEN sealed THEN tradable END,
    CASE WHEN sealed THEN marketable END,
    CASE WHEN sealed THEN tradable_after END,
    CASE WHEN sealed THEN inspect_link END
  FROM item_snapshot
  WHERE id = source
  RETURNING id INTO result;
  -- Copy the attachments to the new snapshot.
  INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, pattern_seed,
    offset_x, offset_y, offset_z, rotation, scale)
  SELECT result, variant_id, attachment_index, slot, wear, pattern_seed,
    offset_x, offset_y, offset_z, rotation, scale
  FROM attachment
  WHERE snapshot_id = source;
  RETURN result;
END
$$;

-- TRAN12. UI29: add a catalogue item to your inventory (random float and seed).
CREATE FUNCTION create_local_item (actor bigint, variant bigint) RETURNS bigint LANGUAGE plpgsql AS $$
DECLARE definition record; generated_float fraction; generated_pattern integer;
  instance bigint;
BEGIN
  PERFORM require_active_account (actor);
  SELECT d.*, v.edition INTO definition FROM item_variant v
    JOIN item d ON d.id = v.item_id
  WHERE v.id = variant;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Unknown catalogue variant';
  END IF;
  -- Random float inside the item's range (if it has one).
  IF definition.min_float IS NOT NULL THEN
    generated_float := definition.min_float + random() * (definition.max_float - definition.min_float);
  END IF;
  -- Generate a paint seed for weapons, knives and gloves.
  IF EXISTS (
    SELECT 1 FROM get_category_ancestors (definition.category_id) p
    WHERE p.code IN ('weapon', 'knife', 'glove')) THEN
    generated_pattern := floor(random() * 1001);
  END IF;
  INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
    VALUES (actor, variant, generated_float, generated_pattern)
  RETURNING id INTO instance;
  -- StatTrak items start with a kill counter of 0.
  INSERT INTO item_snapshot (instance_id, observed_name, counter)
    VALUES (instance, definition.name, CASE WHEN definition.edition = 'stattrak' THEN 0 END);
  RETURN instance;
END
$$;

-- TRAN13. Create a listing draft.
CREATE FUNCTION create_listing_draft (actor bigint, instance bigint, mode listing_kind, title text,
  price credit, deadline timestamptz DEFAULT NULL, description text DEFAULT '')
  RETURNS bigint LANGUAGE plpgsql AS $$
DECLARE current_id bigint; sealed_snapshot_id bigint; result bigint;
BEGIN
  PERFORM require_active_account (actor);
  -- Is it yours and still available? Lock it while we're at it.
  PERFORM 1 FROM item_instance
  WHERE id = instance AND user_id = actor AND available
  FOR UPDATE;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Item unavailable or not owned by you';
  END IF;
  SELECT id INTO current_id FROM item_snapshot
  WHERE instance_id = instance AND sealed_at IS NULL;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Current snapshot required';
  END IF;
  -- Copy and seal the current snapshot for the new draft.
  sealed_snapshot_id := copy_snapshot (current_id, instance, TRUE);
  INSERT INTO listing (snapshot_id, kind, title, price, deadline, description)
    VALUES (sealed_snapshot_id, mode, title, price, deadline, COALESCE(description, ''))
  RETURNING id INTO result;
  RETURN result;
END
$$;

-- TRAN14. Publish a listing.
CREATE FUNCTION publish_listing (actor bigint, target bigint) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM listing_owner WHERE listing_id = target AND seller_id = actor) THEN
    RAISE EXCEPTION 'Listing owner required';
  END IF;
  UPDATE listing
  SET state = 'active'
  WHERE id = target AND state = 'draft' AND deleted_at IS NULL;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Only an undeleted draft can be published';
  END IF;
END
$$;

-- TRAN15. Delete a listing.
CREATE FUNCTION delete_listing (actor bigint, target bigint) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM listing_owner WHERE listing_id = target AND seller_id = actor) THEN
    RAISE EXCEPTION 'Listing owner required';
  END IF;
  IF EXISTS (SELECT 1 FROM purchase WHERE listing_id = target) THEN
    RAISE EXCEPTION 'Purchased listing cannot be deleted';
  END IF;
  UPDATE listing
  SET state = 'stopped', ended_at = clock_timestamp(), stop_reason = 'Withdrawn by seller'
  WHERE id = target AND state = 'active';
  UPDATE listing
  SET deleted_at = clock_timestamp()
  WHERE id = target AND deleted_at IS NULL;
END
$$;

-- Lock the auction and each possible bidder's credit before resolving competing bids.
CREATE FUNCTION lock_auction_for_bidding (actor bigint, target bigint) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
  PERFORM 1 FROM listing WHERE id = target FOR UPDATE;
  PERFORM 1 FROM user_account
  WHERE id = actor
    OR id = (SELECT seller_id FROM listing_owner WHERE listing_id = target)
    OR id IN (SELECT bidder_id FROM automatic_bid_limit WHERE listing_id = target)
  ORDER BY id
  FOR UPDATE;
END
$$;

-- Turn the two best affordable limits into at most one real bid.
CREATE FUNCTION resolve_automatic_bid (target bigint) RETURNS void LANGUAGE plpgsql AS $$
DECLARE leader bid; minimum numeric; winner bigint; maximum numeric; runner_up numeric;
BEGIN
  SELECT * INTO leader FROM leading_bid WHERE listing_id = target;
  SELECT COALESCE(leader.amount + 1, price) INTO minimum FROM listing WHERE id = target;

  SELECT bidder_id, affordable,
    lead(affordable) OVER (ORDER BY affordable DESC, set_at, bidder_id)
  INTO winner, maximum, runner_up
  FROM (
    SELECT limits.bidder_id, limits.set_at,
      LEAST(limits.maximum_amount, get_available_credit (limits.bidder_id, target)) AS affordable
    FROM automatic_bid_limit limits
    JOIN user_account u ON u.id = limits.bidder_id
    WHERE limits.listing_id = target AND u.state = 'active'
  ) candidates
  WHERE affordable >= minimum
  ORDER BY affordable DESC, set_at, bidder_id
  LIMIT 1;

  IF winner IS NULL OR (winner = leader.bidder_id AND runner_up IS NULL) THEN
    RETURN;
  END IF;
  INSERT INTO bid (listing_id, bidder_id, amount, automatic)
  VALUES (target, winner, LEAST(maximum, COALESCE(runner_up + 1, minimum)), TRUE);
END
$$;

CREATE FUNCTION set_automatic_bid_limit (actor bigint, target bigint, value credit) RETURNS void LANGUAGE plpgsql AS $$
DECLARE sale listing; leader bid; seller bigint;
BEGIN
  PERFORM lock_auction_for_bidding (actor, target);
  SELECT * INTO sale FROM listing WHERE id = target;
  SELECT seller_id INTO seller FROM listing_owner WHERE listing_id = target;
  PERFORM require_active_account (actor);
  IF sale.id IS NULL OR sale.kind <> 'auction' OR sale.state <> 'active' OR sale.deadline <= clock_timestamp()
    OR sale.deleted_at IS NOT NULL OR seller = actor THEN
    RAISE EXCEPTION 'Auction is not accepting bids';
  END IF;
  IF value IS NULL THEN
    DELETE FROM automatic_bid_limit WHERE listing_id = target AND bidder_id = actor;
    RETURN;
  END IF;
  PERFORM require_active_account (seller);
  SELECT * INTO leader FROM leading_bid WHERE listing_id = target;
  IF value < (CASE WHEN leader.bidder_id = actor THEN leader.amount ELSE COALESCE(leader.amount + 1, sale.price) END) THEN
    RAISE EXCEPTION 'Automatic bid limit is below the minimum';
  END IF;
  IF value > get_available_credit (actor, target) THEN
    RAISE EXCEPTION 'Insufficient available credit for this automatic bid limit';
  END IF;

  INSERT INTO automatic_bid_limit AS limits (listing_id, bidder_id, maximum_amount)
  VALUES (target, actor, value)
  ON CONFLICT (listing_id, bidder_id) DO UPDATE
    SET maximum_amount = EXCLUDED.maximum_amount, set_at = EXCLUDED.set_at
    WHERE limits.maximum_amount <> EXCLUDED.maximum_amount;
  PERFORM resolve_automatic_bid (target);
END
$$;

-- TRAN16. Place a manual bid and apply any automatic response in the same transaction.
CREATE FUNCTION place_bid (actor bigint, target bigint, value credit) RETURNS bigint LANGUAGE plpgsql AS $$
DECLARE result bigint;
BEGIN
  PERFORM lock_auction_for_bidding (actor, target);
  INSERT INTO bid (listing_id, bidder_id, amount) VALUES (target, actor, value)
  RETURNING id INTO result;
  PERFORM resolve_automatic_bid (target);
  RETURN result;
END
$$;

-- TRAN17. Buy at the asking price.
CREATE FUNCTION buy_listing (actor bigint, target bigint, quoted_price credit) RETURNS bigint
LANGUAGE sql AS $$
  INSERT INTO purchase (listing_id, buyer_id, amount) VALUES (target, actor, quoted_price)
  RETURNING id
$$;

-- TRAN18. Close one auction that's past its deadline.
CREATE FUNCTION close_auction (target bigint) RETURNS bigint LANGUAGE plpgsql AS $$
DECLARE sale listing; winner bid; result bigint;
BEGIN
  -- Lock the auction and check whether it is due.
  SELECT * INTO sale FROM listing WHERE id = target FOR UPDATE;
  IF sale.kind <> 'auction' OR sale.state <> 'active' OR sale.deadline > clock_timestamp() THEN
    RETURN NULL;
  END IF;
  -- End auctions with no bids.
  SELECT * INTO winner FROM leading_bid WHERE listing_id = target;
  IF winner.id IS NULL THEN
    UPDATE listing SET state = 'ended', ended_at = clock_timestamp() WHERE id = target;
    RETURN NULL;
  END IF;
  -- Stop the auction if the seller or winner cannot trade.
  IF EXISTS (
    SELECT 1 FROM user_account
    WHERE id IN (winner.bidder_id, (SELECT seller_id FROM listing_owner WHERE listing_id = target))
      AND state <> 'active') THEN
    UPDATE listing
    SET state = 'stopped', ended_at = clock_timestamp(), stop_reason = 'Account cannot trade'
    WHERE id = target;
    RETURN NULL;
  END IF;
  IF NOT (SELECT i.available FROM item_snapshot s JOIN item_instance i ON i.id = s.instance_id
          WHERE s.id = sale.snapshot_id FOR UPDATE OF i) THEN
    UPDATE listing
    SET state = 'stopped', ended_at = clock_timestamp(), stop_reason = 'Item is unavailable'
    WHERE id = target;
    RETURN NULL;
  END IF;
  -- Award the winning bid.
  INSERT INTO purchase (listing_id, buyer_id, winning_bid_id, amount)
    VALUES (target, winner.bidder_id, winner.id, winner.amount)
  RETURNING id INTO result;
  RETURN result;
END
$$;

-- TRAN04 / TRAN05. Block or unblock a user (unblocking doesn't reopen their listings).
CREATE FUNCTION set_account_blocked (admin bigint, target bigint, blocked boolean, reason text)
  RETURNS void LANGUAGE plpgsql AS $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM administrator WHERE id = admin) THEN
    RAISE EXCEPTION 'Administrator required';
  END IF;
  UPDATE user_account
  SET state = CASE WHEN blocked THEN 'blocked'::account_state ELSE 'active'::account_state END
  WHERE id = target
    AND state = CASE WHEN blocked THEN 'active'::account_state ELSE 'blocked'::account_state END;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Invalid account state';
  END IF;
  IF blocked THEN
    UPDATE listing
    SET state = 'stopped', ended_at = clock_timestamp(), stop_reason = 'Account blocked'
    WHERE state = 'active'
      AND (id IN (SELECT listing_id FROM listing_owner WHERE seller_id = target)
        OR id IN (SELECT listing_id FROM leading_bid WHERE bidder_id = target));
  END IF;
  INSERT INTO moderation_action (administrator_id, kind, reason, user_id)
    VALUES (admin, CASE WHEN blocked THEN 'block_user'::action_kind ELSE 'unblock_user'::action_kind END,
      reason, target);
END
$$;

-- Create a price alert. At most 25 per user; locking the account (require_active_account) makes the count safe.
CREATE FUNCTION create_price_alert (actor bigint, target_item bigint, wanted_edition special_variant,
  wanted_kind listing_kind, price_limit credit, lowest_float fraction, highest_float fraction, wanted_pattern integer)
  RETURNS bigint LANGUAGE plpgsql AS $$
DECLARE result bigint;
BEGIN
  PERFORM require_active_account (actor);
  IF (SELECT count(*) FROM price_alert WHERE user_id = actor) >= 25 THEN
    RAISE EXCEPTION 'You can have at most 25 price alerts';
  END IF;
  IF wanted_edition IS NOT NULL AND NOT EXISTS (
      SELECT 1 FROM item_variant WHERE item_id = target_item AND edition = wanted_edition) THEN
    RAISE EXCEPTION 'This item does not come in that edition';
  END IF;
  INSERT INTO price_alert (user_id, item_id, edition, kind, max_price, min_float, max_float, pattern_seed)
    VALUES (actor, target_item, wanted_edition, wanted_kind, price_limit, lowest_float, highest_float, wanted_pattern)
  RETURNING id INTO result;
  RETURN result;
END
$$;

-- TRAN03 / TRAN11. Close an account (it stays as "Deleted user" so old sales make sense).
CREATE FUNCTION close_account (target bigint) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
  PERFORM 1 FROM user_account WHERE id = target FOR UPDATE;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Unknown account';
  END IF;
  -- Stop active listings owned or led by this account.
  UPDATE listing
  SET state = 'stopped', ended_at = clock_timestamp(), stop_reason = 'Account closed'
  WHERE state = 'active'
    AND (id IN (SELECT listing_id FROM listing_owner WHERE seller_id = target)
      OR id IN (SELECT listing_id FROM leading_bid WHERE bidder_id = target));
  -- Remove the account details while keeping its history.
  UPDATE user_account
  SET state = 'closed', closed_at = COALESCE(closed_at, clock_timestamp()), display_name = 'Deleted user',
    email = NULL, password_hash = NULL, remember_token = NULL, reset_token_hash = NULL, reset_expires_at = NULL,
    biography = NULL, picture = NULL
  WHERE id = target;
  -- Remove connections, notifications and follows.
  DELETE FROM steam_connection WHERE user_id = target;
  DELETE FROM notification WHERE recipient_id = target;
  DELETE FROM auction_follow WHERE user_id = target;
  DELETE FROM automatic_bid_limit WHERE bidder_id = target;
  DELETE FROM price_alert WHERE user_id = target;
  -- Wipe anything that could identify them and take their items off the market.
  UPDATE item_snapshot
  SET inspect_link = NULL, custom_name = NULL
  WHERE instance_id IN (SELECT id FROM item_instance WHERE user_id = target);
  UPDATE item_instance
  SET source_identity = NULL, asset_identifier = NULL, available = FALSE
  WHERE user_id = target;
  UPDATE notification_settings SET snoozed_until = NULL WHERE user_id = target;
END
$$;

-- TRAN18. Runs every 5 seconds: closes due auctions and sends the 'ending soon' notifications.
CREATE FUNCTION process_due_events () RETURNS void LANGUAGE plpgsql AS $$
DECLARE target bigint; due timestamptz;
BEGIN
  FOR target IN
    SELECT id FROM listing
    WHERE kind = 'auction' AND state = 'active' AND deadline <= clock_timestamp()
    ORDER BY deadline, id
  LOOP
    PERFORM close_auction (target);
  END LOOP;
  FOR target, due IN
    SELECT id, deadline FROM listing
    WHERE kind = 'auction' AND state = 'active'
      AND deadline BETWEEN clock_timestamp() AND clock_timestamp() + interval '15 minutes'
  LOOP
    PERFORM notify_auction (target, 'ending', 'ending:' || target || ':' || (due AT TIME ZONE 'UTC')::text);
  END LOOP;
END
$$;
