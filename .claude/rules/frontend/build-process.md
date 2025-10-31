# Frontend Build Process Rules

## ⚠️ NEVER run `npm run build` or `npm run build:ssr`

The development environment already has `npm run dev` running in the background. This process automatically compiles and hot-reloads your changes.

### What to do instead:
- Your changes are automatically picked up by the dev server
- Check the terminal where `npm run dev` is running for any compilation errors
- Use `npm run lint` to check for linting errors
- Use `npm run format` to format code
- TypeScript errors will show up in the dev server output

### Why this matters:
- Running build commands wastes time and resources (can cause memory issues)
- The build process is handled automatically in development
- Build commands are only needed for production deployment
- The dev server provides instant feedback on your changes

### Available npm commands for frontend engineers:
- ✅ `npm run lint` - Check for ESLint errors
- ✅ `npm run format` - Format code with Prettier
- ✅ `npm run format:check` - Check formatting without changes
- ❌ `npm run build` - DO NOT USE (dev server handles this)
- ❌ `npm run build:ssr` - DO NOT USE (dev server handles this)
