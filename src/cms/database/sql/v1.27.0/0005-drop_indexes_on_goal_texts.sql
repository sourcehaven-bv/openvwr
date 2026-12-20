drop
  index "avg_goals_goal_index";

drop
  index "wpg_goals_description_index";

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_11_27_100000_drop_indexes_on_goal_texts"',
    now(),
    now()
  );