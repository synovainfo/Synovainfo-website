// =============================================================================
// Synova Infotech — Seed Configuration
// =============================================================================

export const seedConfig = {
  admin: {
    email: "admin@synovainfo.com",
    password: process.env.SEED_ADMIN_PASSWORD ?? (() => { throw new Error("Set SEED_ADMIN_PASSWORD before seeding"); })(),
    name: "Super Admin",
  },
  site: {
    name: "Synova Infotech",
    url: "https://synovainfo.com",
    description: "Enterprise IT Consulting & Digital Transformation",
  },
} as const;
