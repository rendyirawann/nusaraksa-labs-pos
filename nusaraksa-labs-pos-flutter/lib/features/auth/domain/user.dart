import '../../../core/utils/json.dart';

/// Nama izin dari server (lihat docs/API.md).
class Perm {
  const Perm._();

  static const viewDashboard = 'view_dashboard';
  static const viewKasir = 'view_kasir';
  static const viewOrders = 'view_orders';
  static const viewKitchen = 'view_kitchen';
  static const viewReport = 'view_report';
  static const viewExpense = 'view_expense';
  static const orderCreate = 'order.create';
  static const orderPay = 'order.pay';
  static const orderVoid = 'order.void';
  static const shiftOperate = 'shift.operate';
  static const expenseManage = 'expense.manage';
  static const productManage = 'product.manage';
  static const customerManage = 'customer.manage';
}

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.email,
    this.username,
    this.noWa,
    this.avatarUrl,
    required this.role,
    required this.roleLabel,
    this.permissions = const {},
  });

  final String id;
  final String name;
  final String email;
  final String? username;
  final String? noWa;
  final String? avatarUrl;
  final String role;
  final String roleLabel;
  final Set<String> permissions;

  bool get isSuperadmin => role == 'superadmin';
  bool get isOwnerOrAdmin => role == 'owner' || role == 'admin';
  bool get isKasir => role == 'kasir';
  bool get isKitchen => role == 'kitchen';

  /// Superadmin selalu boleh (sesuai kontrak API).
  bool can(String permission) => isSuperadmin || permissions.contains(permission);

  String get initials {
    final parts = name.trim().split(RegExp(r'\s+')).where((p) => p.isNotEmpty).toList();
    if (parts.isEmpty) return '?';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
        id: asString(j['id']),
        name: asString(j['name'], 'Pengguna'),
        email: asString(j['email']),
        username: asStringOrNull(j['username']),
        noWa: asStringOrNull(j['no_wa']),
        avatarUrl: asStringOrNull(j['avatar_url']),
        role: asString(j['role']),
        roleLabel: asString(j['role_label'], asString(j['role'])),
        permissions: asList(j['permissions']).map((e) => '$e').toSet(),
      );

  AppUser copyWith({String? name, String? noWa}) => AppUser(
        id: id,
        name: name ?? this.name,
        email: email,
        username: username,
        noWa: noWa ?? this.noWa,
        avatarUrl: avatarUrl,
        role: role,
        roleLabel: roleLabel,
        permissions: permissions,
      );
}

class TenantPlan {
  const TenantPlan({required this.code, required this.name, this.modules = const []});

  final String code;
  final String name;
  final List<String> modules;

  factory TenantPlan.fromJson(Map<String, dynamic> j) => TenantPlan(
        code: asString(j['code']),
        name: asString(j['name']),
        modules: asList(j['modules']).map((e) => '$e').toList(),
      );
}

class Tenant {
  const Tenant({
    required this.id,
    required this.code,
    required this.name,
    this.businessType,
    this.city,
    this.logoUrl,
    this.taxPercent = 0,
    this.servicePercent = 0,
    this.useTables = false,
    this.receiptHeader,
    this.receiptFooter,
    this.status,
    this.accessEndsAt,
    this.hasAccess = true,
    this.daysLeft,
    this.plan,
  });

  final int id;
  final String code;
  final String name;
  final String? businessType;
  final String? city;
  final String? logoUrl;
  final double taxPercent;
  final double servicePercent;
  final bool useTables;
  final String? receiptHeader;
  final String? receiptFooter;
  final String? status;
  final DateTime? accessEndsAt;
  final bool hasAccess;
  final int? daysLeft;
  final TenantPlan? plan;

  factory Tenant.fromJson(Map<String, dynamic> j) => Tenant(
        id: asInt(j['id']),
        code: asString(j['code']),
        name: asString(j['name'], 'Toko'),
        businessType: asStringOrNull(j['business_type']),
        city: asStringOrNull(j['city']),
        logoUrl: asStringOrNull(j['logo_url']),
        taxPercent: asDouble(j['tax_percent']),
        servicePercent: asDouble(j['service_percent']),
        useTables: asBool(j['use_tables']),
        receiptHeader: asStringOrNull(j['receipt_header']),
        receiptFooter: asStringOrNull(j['receipt_footer']),
        status: asStringOrNull(j['status']),
        accessEndsAt: asDate(j['access_ends_at']),
        hasAccess: asBool(j['has_access'], true),
        daysLeft: asIntOrNull(j['days_left']),
        plan: j['plan'] is Map ? TenantPlan.fromJson(asMap(j['plan'])) : null,
      );
}

/// Hasil login / `/auth/me`.
class Session {
  const Session({required this.user, this.tenant, this.token});

  final AppUser user;
  final Tenant? tenant;
  final String? token;

  factory Session.fromJson(Map<String, dynamic> j) => Session(
        user: AppUser.fromJson(asMap(j['user'])),
        tenant: j['tenant'] is Map ? Tenant.fromJson(asMap(j['tenant'])) : null,
        token: asStringOrNull(j['token']),
      );
}
