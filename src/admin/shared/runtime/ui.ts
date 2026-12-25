/**
 * The parts of the design system an add-on gets, themed by this app.
 *
 * By name, so that the build leaves out what neither plugin uses: the whole
 * library is 4 MB. weDocs Pro checks its imports against this file, so a part
 * it needs is added here first.
 */

export {
  Avatar,
  AvatarFallback,
  AvatarImage,
  Badge,
  Button,
  Card,
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
  Input,
  LabeledCheckbox,
  License,
  Notice,
  NoticeTitle,
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
  Sortable,
  SortableDragHandle,
  SortableItem,
  Switch,
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
  Textarea,
  toast,
} from '@wedevs/plugin-ui';
