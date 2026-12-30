import '../../../core/utils/json.dart';

class ProductAddon {
  const ProductAddon({required this.id, required this.name, required this.price});

  final int id;
  final String name;
  final int price;

  factory ProductAddon.fromJson(Map<String, dynamic> j) =>
      ProductAddon(id: asInt(j['id']), name: asString(j['name']), price: asInt(j['price']));

  @override
  bool operator ==(Object other) => other is ProductAddon && other.id == id;

  @override
  int get hashCode => id.hashCode;
}

class Product {
  const Product({
    required this.id,
    required this.name,
    required this.price,
    this.categoryId,
    this.categoryName,
    this.sku,
    this.description,
    this.imageUrl,
    this.isAvailable = true,
    this.trackStock = false,
    this.stock = 0,
    this.isSellable = true,
    this.addons = const [],
  });

  final int id;
  final String name;
  final int price;
  final int? categoryId;
  final String? categoryName;
  final String? sku;
  final String? description;
  final String? imageUrl;
  final bool isAvailable;
  final bool trackStock;
  final int stock;
  final bool isSellable;
  final List<ProductAddon> addons;

  /// Bisa dijual sekarang: tersedia dan (bila stok dilacak) masih ada.
  bool get canSell => isAvailable && isSellable;

  String get unavailableLabel => !isAvailable ? 'Habis' : (trackStock && stock <= 0 ? 'Stok habis' : 'Tidak tersedia');

  factory Product.fromJson(Map<String, dynamic> j) => Product(
        id: asInt(j['id']),
        name: asString(j['name']),
        price: asInt(j['price']),
        categoryId: asIntOrNull(j['category_id']),
        categoryName: asStringOrNull(j['category_name']),
        sku: asStringOrNull(j['sku']),
        description: asStringOrNull(j['description']),
        imageUrl: asStringOrNull(j['image_url']),
        isAvailable: asBool(j['is_available'], true),
        trackStock: asBool(j['track_stock']),
        stock: asInt(j['stock']),
        isSellable: asBool(j['is_sellable'], true),
        addons: mapList(j['addons'], ProductAddon.fromJson),
      );

  @override
  bool operator ==(Object other) => other is Product && other.id == id;

  @override
  int get hashCode => id.hashCode;
}

class Category {
  const Category({required this.id, required this.name, this.slug, this.productsCount = 0});

  final int id;
  final String name;
  final String? slug;
  final int productsCount;

  factory Category.fromJson(Map<String, dynamic> j) => Category(
        id: asInt(j['id']),
        name: asString(j['name']),
        slug: asStringOrNull(j['slug']),
        productsCount: asInt(j['products_count']),
      );

  @override
  bool operator ==(Object other) => other is Category && other.id == id;

  @override
  int get hashCode => id.hashCode;
}

class DiningTable {
  const DiningTable({required this.id, required this.code, this.area, this.capacity, this.isOccupied = false});

  final int id;
  final String code;
  final String? area;
  final int? capacity;
  final bool isOccupied;

  factory DiningTable.fromJson(Map<String, dynamic> j) => DiningTable(
        id: asInt(j['id']),
        code: asString(j['code']),
        area: asStringOrNull(j['area']),
        capacity: asIntOrNull(j['capacity']),
        isOccupied: asBool(j['is_occupied']),
      );

  @override
  bool operator ==(Object other) => other is DiningTable && other.id == id;

  @override
  int get hashCode => id.hashCode;
}

class Customer {
  const Customer({required this.id, required this.name, this.phone});

  final int id;
  final String name;
  final String? phone;

  factory Customer.fromJson(Map<String, dynamic> j) =>
      Customer(id: asInt(j['id']), name: asString(j['name']), phone: asStringOrNull(j['phone']));

  @override
  bool operator ==(Object other) => other is Customer && other.id == id;

  @override
  int get hashCode => id.hashCode;
}
