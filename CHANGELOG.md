## [8.9.12](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.11...v8.9.12) (2026-12-26)

### Bug Fixes

* do not warn for request state a static helper of another class only passes to a rule ([#426](https://github.com/pentacore/Laravel-Typefinder/issues/426)) ([e2f59fd](https://github.com/pentacore/Laravel-Typefinder/commit/e2f59fdfe991ffb911864f3b5a81938181748662))

## [8.9.11](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.10...v8.9.11) (2026-12-25)

### Bug Fixes

* do not warn for a request-state branch that only configures a string or custom rule ([#422](https://github.com/pentacore/Laravel-Typefinder/issues/422), [#423](https://github.com/pentacore/Laravel-Typefinder/issues/423), [#424](https://github.com/pentacore/Laravel-Typefinder/issues/424)) ([5c32dfd](https://github.com/pentacore/Laravel-Typefinder/commit/5c32dfd23b158928e5397ef6bfced59bfc750cde))
* keep the request-state warning when a variable or helper writes another rule into a parameter ([#422](https://github.com/pentacore/Laravel-Typefinder/issues/422)) ([711ec3b](https://github.com/pentacore/Laravel-Typefinder/commit/711ec3bf83ad49bd62128549c917e0ff6cd8d0de))

## [8.9.10](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.9...v8.9.10) (2026-12-25)

### Bug Fixes

* do not warn for a request-state value that a helper only passes to a rule ([#420](https://github.com/pentacore/Laravel-Typefinder/issues/420)) ([2b1d29e](https://github.com/pentacore/Laravel-Typefinder/commit/2b1d29e720036b27a5e1624fd7295b24c0d7c7a0))

## [8.9.9](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.8...v8.9.9) (2026-12-25)

### Bug Fixes

* correct the Laravel Boost guideline and bring the docs up to date ([#416](https://github.com/pentacore/Laravel-Typefinder/issues/416)) ([bea702f](https://github.com/pentacore/Laravel-Typefinder/commit/bea702fca284390126b1226ca062dafe93d98150))
* type a resource prop with AddTypefinderPageRector ([#417](https://github.com/pentacore/Laravel-Typefinder/issues/417)) ([95e9063](https://github.com/pentacore/Laravel-Typefinder/commit/95e9063ad80f8f30343ca7d55e2db689f9400e86))

## [8.9.8](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.7...v8.9.8) (2026-12-25)

### Bug Fixes

* document all shared props with SyncSharedPropsShapeRector ([#413](https://github.com/pentacore/Laravel-Typefinder/issues/413)) ([5ac629f](https://github.com/pentacore/Laravel-Typefinder/commit/5ac629fdc8789dcc7645b24a7cac6627579bd65e))
* type a documented collection as the call that builds it ([#412](https://github.com/pentacore/Laravel-Typefinder/issues/412)) ([b110f22](https://github.com/pentacore/Laravel-Typefinder/commit/b110f22ae3bd119123c34ce9e6038931bc54c1c7))

## [8.9.7](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.6...v8.9.7) (2026-12-25)

### Bug Fixes

* add null to a nested resource over a relation that may be empty ([#337](https://github.com/pentacore/Laravel-Typefinder/issues/337)) ([e734f32](https://github.com/pentacore/Laravel-Typefinder/commit/e734f320e61ed3c6d69181c3eba63cabbec51a46))
* add the props of an Inertia middleware's shareOnce() to SharedPageProps ([#357](https://github.com/pentacore/Laravel-Typefinder/issues/357)) ([d770316](https://github.com/pentacore/Laravel-Typefinder/commit/d77031680d04bba20246fce1b496cc15dc944c71))
* do not read a broadcast property as null before the constructor sets it ([#352](https://github.com/pentacore/Laravel-Typefinder/issues/352)) ([b64579d](https://github.com/pentacore/Laravel-Typefinder/commit/b64579d08fc0936d3bcdaf74f823487bc6931ecd))
* do not type a JsonApiResource as its model ([#334](https://github.com/pentacore/Laravel-Typefinder/issues/334)) ([07c2f1e](https://github.com/pentacore/Laravel-Typefinder/commit/07c2f1ed9dde9f210ffb048ad32ae832ca13c8c3))
* do not type a keyed collection as a list in the Rector rules ([#356](https://github.com/pentacore/Laravel-Typefinder/issues/356)) ([bd860d7](https://github.com/pentacore/Laravel-Typefinder/commit/bd860d77f7a2a5f96a31aa2dc9a4265505968b03))
* do not type a request from the documented containers of the request before it ([#325](https://github.com/pentacore/Laravel-Typefinder/issues/325)) ([b29280f](https://github.com/pentacore/Laravel-Typefinder/commit/b29280f09a67d1d8749f0d659c65bc19f44f7920))
* do not use the global Record in a file with a type named Record ([#315](https://github.com/pentacore/Laravel-Typefinder/issues/315)) ([4588cc9](https://github.com/pentacore/Laravel-Typefinder/commit/4588cc98150e13563026f5a718c197aa2d604974))
* emit a relation of a custom relation class as unknown, with a warning ([#317](https://github.com/pentacore/Laravel-Typefinder/issues/317)) ([9015bd5](https://github.com/pentacore/Laravel-Typefinder/commit/9015bd50c74bbb28730330ab957f717a93bf304a))
* emit a relation with the key of a column as one member ([#310](https://github.com/pentacore/Laravel-Typefinder/issues/310)) ([0336ed1](https://github.com/pentacore/Laravel-Typefinder/commit/0336ed11a0622479a2e19d425857eabb37e76f17))
* extract a request again when an enum its rules read changes ([#326](https://github.com/pentacore/Laravel-Typefinder/issues/326)) ([7b3787a](https://github.com/pentacore/Laravel-Typefinder/commit/7b3787ae32f6699681879c20230cfc5212f530a4))
* handle errors of the watcher process and its stdin ([#364](https://github.com/pentacore/Laravel-Typefinder/issues/364)) ([d94755a](https://github.com/pentacore/Laravel-Typefinder/commit/d94755a2daf756d979d1ccef7a4730f3fb488e3d))
* keep a comma in a parameter of an array-form rule ([#322](https://github.com/pentacore/Laravel-Typefinder/issues/322)) ([56643d2](https://github.com/pentacore/Laravel-Typefinder/commit/56643d2e0f0f0e6c806ab81817e40de76c2a8d4c))
* keep a required created_at and an app-assigned key in the Create type ([#314](https://github.com/pentacore/Laravel-Typefinder/issues/314)) ([e987d18](https://github.com/pentacore/Laravel-Typefinder/commit/e987d18ef6ed4ee2c47f548abd95fe8441f960be))
* keep characters intact that are split over two chunks of watcher output ([#365](https://github.com/pentacore/Laravel-Typefinder/issues/365)) ([ba79e41](https://github.com/pentacore/Laravel-Typefinder/commit/ba79e414df8afce0978432998f18a0582116f022))
* keep the error listener of a watcher that failed its handshake ([#364](https://github.com/pentacore/Laravel-Typefinder/issues/364)) ([bc37a74](https://github.com/pentacore/Laravel-Typefinder/commit/bc37a74230db0a9c8bba90ea9d510a2ac7f541f3))
* keep the other branches of a Rule::when() on a field with rules for its keys ([#327](https://github.com/pentacore/Laravel-Typefinder/issues/327)) ([c9eb849](https://github.com/pentacore/Laravel-Typefinder/commit/c9eb84970b1a303b305e8cb0f828254f97c4cd4c))
* leave $broadcastQueue out of a broadcast payload type ([#353](https://github.com/pentacore/Laravel-Typefinder/issues/353)) ([6788ab0](https://github.com/pentacore/Laravel-Typefinder/commit/6788ab0a9c47a51f4dbc222117ead02d54dd25b5))
* leave generated columns out of the Create and Update types ([#312](https://github.com/pentacore/Laravel-Typefinder/issues/312)) ([c0074c6](https://github.com/pentacore/Laravel-Typefinder/commit/c0074c62976a83b5463fd9a7d50a69b3c9614d35))
* let extend replace a key of the model type ([#335](https://github.com/pentacore/Laravel-Typefinder/issues/335)) ([dff9d83](https://github.com/pentacore/Laravel-Typefinder/commit/dff9d83c8d9928e4ee983443bd8db32287500267))
* make a field nullable when a Rule::anyOf() set is ([#321](https://github.com/pentacore/Laravel-Typefinder/issues/321)) ([793eaf9](https://github.com/pentacore/Laravel-Typefinder/commit/793eaf957326609fffcbfcde681fd983e0bc3b33))
* make a parent optional when an override makes its only keys optional ([#330](https://github.com/pentacore/Laravel-Typefinder/issues/330)) ([a259720](https://github.com/pentacore/Laravel-Typefinder/commit/a2597207cde4c1dec3715ebdd087cb8e7c43f25f))
* make a shared prop optional when not every Inertia middleware has it ([#359](https://github.com/pentacore/Laravel-Typefinder/issues/359)) ([f85fb58](https://github.com/pentacore/Laravel-Typefinder/commit/f85fb58f752c38603c66785df0ba88e7202ed528))
* make an attribute stored in several columns nullable as its [@property](https://github.com/property) tag says ([#305](https://github.com/pentacore/Laravel-Typefinder/issues/305)) ([8ff4777](https://github.com/pentacore/Laravel-Typefinder/commit/8ff477744ff0276b6acf7b1658086b4d2be13134))
* make an optional or deferred shared Inertia prop optional ([#350](https://github.com/pentacore/Laravel-Typefinder/issues/350)) ([24f7788](https://github.com/pentacore/Laravel-Typefinder/commit/24f778800a116307924a28fac11dcb13069115c3))
* parenthesise a compound type before making it an array ([#328](https://github.com/pentacore/Laravel-Typefinder/issues/328)) ([fa08f06](https://github.com/pentacore/Laravel-Typefinder/commit/fa08f064377a26869dab4fe59c1292c2a84f9a7c))
* prefer an imported class over a PHPDoc keyword of the same name ([#342](https://github.com/pentacore/Laravel-Typefinder/issues/342)) ([bcd90e6](https://github.com/pentacore/Laravel-Typefinder/commit/bcd90e6adcf65437656f94dbc0a9b3268ca3c2b7))
* read a broadcastAs() that uses a property ([#351](https://github.com/pentacore/Laravel-Typefinder/issues/351)) ([f7cd142](https://github.com/pentacore/Laravel-Typefinder/commit/f7cd142c5ffe8816ecee40b7228416151fe00fae))
* read shared props of a middleware that extends an app middleware ([#358](https://github.com/pentacore/Laravel-Typefinder/issues/358)) ([c2f53f6](https://github.com/pentacore/Laravel-Typefinder/commit/c2f53f66141689e599db9c0e8f7bb5112f453038))
* read the rules of a trait of a trait and of an aliased trait method ([#323](https://github.com/pentacore/Laravel-Typefinder/issues/323)) ([c05906c](https://github.com/pentacore/Laravel-Typefinder/commit/c05906cb4b34da81dc30b121c81dc9c42af020d7))
* reference a documented ResourceCollection class that has a type ([#336](https://github.com/pentacore/Laravel-Typefinder/issues/336)) ([40d51ec](https://github.com/pentacore/Laravel-Typefinder/commit/40d51ecc700a5e14db6c8db13792913eb1424929))
* remove the conflict markers of the merge ([33539b6](https://github.com/pentacore/Laravel-Typefinder/commit/33539b6aefd69a0cad2b985cbc2328e85be5b47a))
* report a request-state branch through a switch or a local variable ([#324](https://github.com/pentacore/Laravel-Typefinder/issues/324)) ([0720eae](https://github.com/pentacore/Laravel-Typefinder/commit/0720eaeb15109fad35e5d4c513f145358456c0ea))
* sync a resource shape by whole lines, so comments stay with their key ([#344](https://github.com/pentacore/Laravel-Typefinder/issues/344), [#345](https://github.com/pentacore/Laravel-Typefinder/issues/345)) ([18fe16a](https://github.com/pentacore/Laravel-Typefinder/commit/18fe16ada160cb55d564ac46c7c99932e17ae4cd))
* tag a page whose component name is a number ([#354](https://github.com/pentacore/Laravel-Typefinder/issues/354)) ([7499758](https://github.com/pentacore/Laravel-Typefinder/commit/74997588e68fc91e7314935a872a9eeee49d424b))
* tag the pages of single-action controllers ([#355](https://github.com/pentacore/Laravel-Typefinder/issues/355)) ([7e48934](https://github.com/pentacore/Laravel-Typefinder/commit/7e4893455455a711e7153613158f03d2cfc7c1da))
* type a collection of a resource that preserves its keys ([#341](https://github.com/pentacore/Laravel-Typefinder/issues/341)) ([45b5b15](https://github.com/pentacore/Laravel-Typefinder/commit/45b5b15fb7d6efb2c129eba548e76bdeb57fcdfd))
* type a form request that has constructor dependencies ([#329](https://github.com/pentacore/Laravel-Typefinder/issues/329)) ([fbb0afa](https://github.com/pentacore/Laravel-Typefinder/commit/fbb0afa8c01c1ee512017bdd42db7eb38ed95f2e))
* type a keyed rule set of Rule::anyOf() as an object ([#320](https://github.com/pentacore/Laravel-Typefinder/issues/320)) ([e21ec4c](https://github.com/pentacore/Laravel-Typefinder/commit/e21ec4ce07edaf4bd8eb021d640bb5d5997ad21b))
* type a PostgreSQL enum column of a pivot, and report unknown pivot column types ([#316](https://github.com/pentacore/Laravel-Typefinder/issues/316)) ([d76eeaa](https://github.com/pentacore/Laravel-Typefinder/commit/d76eeaa852d58faaf15ccc2469e2f1563df70a60))
* type a resource collection with the toArray() of make:resource ([#339](https://github.com/pentacore/Laravel-Typefinder/issues/339)) ([263e32e](https://github.com/pentacore/Laravel-Typefinder/commit/263e32e986f5165cf3a3e4fe85ba457d0de3e665))
* type an empty array literal in a resource as an array ([#340](https://github.com/pentacore/Laravel-Typefinder/issues/340)) ([6258ad2](https://github.com/pentacore/Laravel-Typefinder/commit/6258ad26e0f67e50bea45b65456d89ae531c598d))
* use the timestamp names a pivot relation gives ([#313](https://github.com/pentacore/Laravel-Typefinder/issues/313)) ([98cbd8f](https://github.com/pentacore/Laravel-Typefinder/commit/98cbd8f492576c52d5319097868fde664762d351))
* wrap a resource page prop as its with() and its shapes say ([#338](https://github.com/pentacore/Laravel-Typefinder/issues/338)) ([3b0d401](https://github.com/pentacore/Laravel-Typefinder/commit/3b0d401fb07c78e48b033a3d93672752841925f9))
* write self instead of static in a migrated Typefinder attribute ([#347](https://github.com/pentacore/Laravel-Typefinder/issues/347)) ([60cfe9b](https://github.com/pentacore/Laravel-Typefinder/commit/60cfe9be656914a25dcd2c9ab7212abbacd8c77a))

## [8.9.6](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.5...v8.9.6) (2026-12-25)

### Bug Fixes

* report an accessor that throws, and test the uncovered lines of the last release ([ddd6c87](https://github.com/pentacore/Laravel-Typefinder/commit/ddd6c8706ffaa38a66d4f400ea2494954b867903))
* skip output before the watcher handshake instead of failing the start ([#363](https://github.com/pentacore/Laravel-Typefinder/issues/363)) ([3e5777d](https://github.com/pentacore/Laravel-Typefinder/commit/3e5777d8441de2fe84a194c483ca30ef0bf27e0f))

## [8.9.5](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.4...v8.9.5) (2026-12-25)

### Bug Fixes

* alias clashing imports, nest dotted props and fix circular morphTo and With types ([#311](https://github.com/pentacore/Laravel-Typefinder/issues/311), [#318](https://github.com/pentacore/Laravel-Typefinder/issues/318), [#331](https://github.com/pentacore/Laravel-Typefinder/issues/331), [#348](https://github.com/pentacore/Laravel-Typefinder/issues/348)) ([89e9a12](https://github.com/pentacore/Laravel-Typefinder/commit/89e9a12c79991cc2c4abad8597672bc206c5a182))
* give every pivot table a valid type name ([#309](https://github.com/pentacore/Laravel-Typefinder/issues/309)) ([c035361](https://github.com/pentacore/Laravel-Typefinder/commit/c0353612a4496e3f1b88d808038247890346022d))
* include the default of when() and similar in the type ([#332](https://github.com/pentacore/Laravel-Typefinder/issues/332)) ([52a8051](https://github.com/pentacore/Laravel-Typefinder/commit/52a8051e5efab0fbb1ffb25af52b1debc9a4fd10))
* list encrypted private channels in a map of their own ([#349](https://github.com/pentacore/Laravel-Typefinder/issues/349)) ([92b24ce](https://github.com/pentacore/Laravel-Typefinder/commit/92b24ce6f57713b3c2a0cf6bd56b79c16e1bb6ff))
* read rule names as Laravel does, int and bool included ([#319](https://github.com/pentacore/Laravel-Typefinder/issues/319)) ([78cc926](https://github.com/pentacore/Laravel-Typefinder/commit/78cc926d5f25452870a201aca25a49dc276e6f09))
* type a column with an accessor as the accessor when read ([#308](https://github.com/pentacore/Laravel-Typefinder/issues/308)) ([9040137](https://github.com/pentacore/Laravel-Typefinder/commit/9040137fbef1fd2c2e6a77b4fd3dc33589d74733))
* update types that name a resource when resources are added or ignored ([#333](https://github.com/pentacore/Laravel-Typefinder/issues/333)) ([a22bb2d](https://github.com/pentacore/Laravel-Typefinder/commit/a22bb2d5a74ed1dcb687dd52ff37c2cbfea4650e))

## [8.9.4](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.3...v8.9.4) (2026-12-25)

### Bug Fixes

* add keys to a multi-line shape with one key without a stray brace ([#343](https://github.com/pentacore/Laravel-Typefinder/issues/343)) ([205170e](https://github.com/pentacore/Laravel-Typefinder/commit/205170e0d92803fe0684030da4c1246607596fbf))
* keep node:module external so the published plugin refreshes Vue's type cache ([#306](https://github.com/pentacore/Laravel-Typefinder/issues/306)) ([24bde7a](https://github.com/pentacore/Laravel-Typefinder/commit/24bde7a9612bfaa59be4280c1433aefbd97a2cff))
* migrate legacy methods only in classes that use the legacy trait or interface ([#346](https://github.com/pentacore/Laravel-Typefinder/issues/346)) ([b84c4cc](https://github.com/pentacore/Laravel-Typefinder/commit/b84c4ccb757f31ccc5c11b884b4bced77991bf50))
* name the file a syntax error is in ([#360](https://github.com/pentacore/Laravel-Typefinder/issues/360)) ([9e11d3f](https://github.com/pentacore/Laravel-Typefinder/commit/9e11d3f0b29ac296668bbd504f358089ee117d69))
* never delete files typefinder did not generate ([#307](https://github.com/pentacore/Laravel-Typefinder/issues/307)) ([e332fba](https://github.com/pentacore/Laravel-Typefinder/commit/e332fba21562dafb99a231698c610af2d15e1cad))
* report what the watcher wrote to stderr when it fails to start ([#362](https://github.com/pentacore/Laravel-Typefinder/issues/362)) ([b6934ed](https://github.com/pentacore/Laravel-Typefinder/commit/b6934edf2667504615f3a7e7b0cad84558b49d29))
* start the dev server when the initial regeneration fails ([#361](https://github.com/pentacore/Laravel-Typefinder/issues/361)) ([b69a21b](https://github.com/pentacore/Laravel-Typefinder/commit/b69a21bc181938bb71bddf42b9e3a5e0b1bf1ba5))

## [8.9.3](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.2...v8.9.3) (2026-12-25)

### Bug Fixes

* keep fillable attributes that are no column in the write types, or warn ([#302](https://github.com/pentacore/Laravel-Typefinder/issues/302)) ([f322c3a](https://github.com/pentacore/Laravel-Typefinder/commit/f322c3a70f52fa5af34cdcade7550ab8c36369bf))
* type an override naming a class with no generated type as unknown, with a warning ([#300](https://github.com/pentacore/Laravel-Typefinder/issues/300)) ([0a0bee0](https://github.com/pentacore/Laravel-Typefinder/commit/0a0bee07f2fa89216c5222ea0d95741f15505df7))

## [8.9.2](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.1...v8.9.2) (2026-12-25)

### Bug Fixes

* import bare model, enum and resource names in resource, override and broadcast types ([#297](https://github.com/pentacore/Laravel-Typefinder/issues/297), [#299](https://github.com/pentacore/Laravel-Typefinder/issues/299)) ([a105f64](https://github.com/pentacore/Laravel-Typefinder/commit/a105f64929c1925addefd6f58370f452571a40f6))

## [8.9.1](https://github.com/pentacore/Laravel-Typefinder/compare/v8.9.0...v8.9.1) (2026-12-25)

### Bug Fixes

* read the container of a nullable [@var](https://github.com/var) on an array rule with .* children ([#296](https://github.com/pentacore/Laravel-Typefinder/issues/296)) ([a9a4b9d](https://github.com/pentacore/Laravel-Typefinder/commit/a9a4b9d0195e330f1982d7f802503661c960114d))

## [8.9.0](https://github.com/pentacore/Laravel-Typefinder/compare/v8.8.1...v8.9.0) (2026-12-25)

### Features

* declare page props a helper resolves with TypefinderPage's resolved option ([#289](https://github.com/pentacore/Laravel-Typefinder/issues/289)) ([a14c1c8](https://github.com/pentacore/Laravel-Typefinder/commit/a14c1c8f7f4ad515b5ebe8f4e1ec3cfb3ef89756))

### Bug Fixes

* type a bare array rule from its [@var](https://github.com/var) PHPDoc ([#290](https://github.com/pentacore/Laravel-Typefinder/issues/290)) ([48055a7](https://github.com/pentacore/Laravel-Typefinder/commit/48055a702578c382c3611a61fe5d64e4e74f92a9))

## [8.8.1](https://github.com/pentacore/Laravel-Typefinder/compare/v8.8.0...v8.8.1) (2026-12-18)

### Bug Fixes

* type a page prop passed as a resource's resolve() array unwrapped ([#287](https://github.com/pentacore/Laravel-Typefinder/issues/287)) ([6eb3ea3](https://github.com/pentacore/Laravel-Typefinder/commit/6eb3ea3c11cca75a23d7e8f82ee8a51c356b8117))

## [8.8.0](https://github.com/pentacore/Laravel-Typefinder/compare/v8.7.6...v8.8.0) (2026-12-18)

### Features

* map models with no generated type to a TypeScript type with models.type_map ([#274](https://github.com/pentacore/Laravel-Typefinder/issues/274)) ([7e58825](https://github.com/pentacore/Laravel-Typefinder/commit/7e58825f553bd741015910c05dc2854b32ba29b2))
* type the keys a resource's with() documents as {Name}With ([#279](https://github.com/pentacore/Laravel-Typefinder/issues/279)) ([4125bfe](https://github.com/pentacore/Laravel-Typefinder/commit/4125bfe211bdc78a4b7dfe295dda49aaf49a7982))

### Bug Fixes

* do not warn for a request-state branch that only configures a rule object ([#277](https://github.com/pentacore/Laravel-Typefinder/issues/277)) ([2e03694](https://github.com/pentacore/Laravel-Typefinder/commit/2e036949fd1dbb0ea075ca03cd1ca0b21a819637))
* import a bare model, enum or resource name in a page prop ([#278](https://github.com/pentacore/Laravel-Typefinder/issues/278)) ([2ba1069](https://github.com/pentacore/Laravel-Typefinder/commit/2ba1069a589cbfa89bfb907742a84807f27d23bd))
* type a bare resource collection key from the collection call in toArray() ([#276](https://github.com/pentacore/Laravel-Typefinder/issues/276)) ([e6f639f](https://github.com/pentacore/Laravel-Typefinder/commit/e6f639f48df4f14cf4f3cc0f7098575a56be0dad))
* type a rule enum that gets no generated type as unknown, with a warning ([#275](https://github.com/pentacore/Laravel-Typefinder/issues/275)) ([1fd4533](https://github.com/pentacore/Laravel-Typefinder/commit/1fd453378cc8f50779a803126d4e7dbcc96c146d))

## [8.7.6](https://github.com/pentacore/Laravel-Typefinder/compare/v8.7.5...v8.7.6) (2026-12-16)

### Bug Fixes

* check a union of documented resource shapes for key drift ([f77fea4](https://github.com/pentacore/Laravel-Typefinder/commit/f77fea4c1aa7cac819fa7291cdf62d7cb7858aff))
* combine pivot columns from relations sharing a table ([dbd10b9](https://github.com/pentacore/Laravel-Typefinder/commit/dbd10b968de8daa3b66d91accc233c811be32c67))
* generate resource types from unions of documented shapes ([024333c](https://github.com/pentacore/Laravel-Typefinder/commit/024333c6ba134a3618d54873c41ea0911454a987))
* keep pivot column order and require read columns at the relation ([d2d7844](https://github.com/pentacore/Laravel-Typefinder/commit/d2d784455c1f7523a86557c1cfd5837dfcaad741))

## [8.7.5](https://github.com/pentacore/Laravel-Typefinder/compare/v8.7.4...v8.7.5) (2026-12-10)

### Bug Fixes

* type a relation that throws on a blank model from its [@return](https://github.com/return) doc ([8b85759](https://github.com/pentacore/Laravel-Typefinder/commit/8b857593ae02b2ec66eb785ab949680231310c5c))

## [8.7.4](https://github.com/pentacore/Laravel-Typefinder/compare/v8.7.3...v8.7.4) (2026-12-09)

### Bug Fixes

* retry rules() with a null user and route when the stand-in reaches a typed parameter ([00a74d7](https://github.com/pentacore/Laravel-Typefinder/commit/00a74d7d0c66bc09492cb2ed8198d5e4eb1cba94))

## [8.7.3](https://github.com/pentacore/Laravel-Typefinder/compare/v8.7.2...v8.7.3) (2026-12-09)

### Bug Fixes

* type array rules with .* items as a list or a string-keyed map, and honour a [@var](https://github.com/var) on the key ([8c28afc](https://github.com/pentacore/Laravel-Typefinder/commit/8c28afcbef0d82140a0642547b91acaea857a9c8))

## [8.7.2](https://github.com/pentacore/Laravel-Typefinder/compare/v8.7.1...v8.7.2) (2026-12-09)

### Bug Fixes

* treat $guarded = false as nothing guarded in write shapes ([c7b8883](https://github.com/pentacore/Laravel-Typefinder/commit/c7b888300f2d6a1addca8b99c3a2edd55e577585))

## [8.7.1](https://github.com/pentacore/Laravel-Typefinder/compare/v8.7.0...v8.7.1) (2026-12-04)

### Bug Fixes

* let the list rule narrow an array field to a list ([#255](https://github.com/pentacore/Laravel-Typefinder/issues/255)) ([4f8999e](https://github.com/pentacore/Laravel-Typefinder/commit/4f8999e51a7b8a9e973fff139352c44009d43cd9))

### Dependencies and Other Build Updates

* hold phpstan at 2.3.x until rector supports phpstan 2.4 ([0c2aa4d](https://github.com/pentacore/Laravel-Typefinder/commit/0c2aa4d9d78b57cc13dbfb83e25c42caee1d57c1))

## [8.7.0](https://github.com/pentacore/Laravel-Typefinder/compare/v8.6.0...v8.7.0) (2026-12-02)

### Features

* declare several broadcast channels on #[TypefinderBroadcast] and prefill model properties in channel names ([#251](https://github.com/pentacore/Laravel-Typefinder/issues/251)) ([5db860e](https://github.com/pentacore/Laravel-Typefinder/commit/5db860e6b74528060c60e6a61e1e383f841817dc))

### Bug Fixes

* let command: false disable the Vite dev watcher and skip it under Vitest ([#252](https://github.com/pentacore/Laravel-Typefinder/issues/252)) ([0e85bb5](https://github.com/pentacore/Laravel-Typefinder/commit/0e85bb51bb64bd162f521ad3976f718afb541c1c))

## [8.6.0](https://github.com/pentacore/Laravel-Typefinder/compare/v8.5.0...v8.6.0) (2026-11-27)

### Features

* convert PHPDoc page props, read broadcastWith() shapes, refresh Vue types on regen ([301d6e1](https://github.com/pentacore/Laravel-Typefinder/commit/301d6e16d6db5dc889e81ecd24235c2506e3041b)), closes [#245](https://github.com/pentacore/Laravel-Typefinder/issues/245) [#246](https://github.com/pentacore/Laravel-Typefinder/issues/246) [#247](https://github.com/pentacore/Laravel-Typefinder/issues/247) [#248](https://github.com/pentacore/Laravel-Typefinder/issues/248) [#249](https://github.com/pentacore/Laravel-Typefinder/issues/249)

## [8.5.0](https://github.com/pentacore/Laravel-Typefinder/compare/v8.4.2...v8.5.0) (2026-11-26)

### Features

* add Rector rules for apps that use Typefinder ([cfa0e33](https://github.com/pentacore/Laravel-Typefinder/commit/cfa0e334a312815a4333ff1d791fedb5d00d707b))

### Bug Fixes

* type a resource page prop in its response wrapper ([#241](https://github.com/pentacore/Laravel-Typefinder/issues/241)) ([8d909c6](https://github.com/pentacore/Laravel-Typefinder/commit/8d909c612a8272768203aea75df6e69ac16ab48d))

## [8.4.2](https://github.com/pentacore/Laravel-Typefinder/compare/v8.4.1...v8.4.2) (2026-11-25)

### Bug Fixes

* keep narrowed PHPDoc array keys and read a [@typefinder-return](https://github.com/typefinder-return) tag ([#236](https://github.com/pentacore/Laravel-Typefinder/issues/236), [#237](https://github.com/pentacore/Laravel-Typefinder/issues/237)) ([074005b](https://github.com/pentacore/Laravel-Typefinder/commit/074005b91bd3ce90bb891bf1ef9d4493b72ccf51))

## [8.4.1](https://github.com/pentacore/Laravel-Typefinder/compare/v8.4.0...v8.4.1) (2026-11-25)

### Bug Fixes

* resolve request, model and Inertia typing gaps ([#230](https://github.com/pentacore/Laravel-Typefinder/issues/230)-[#234](https://github.com/pentacore/Laravel-Typefinder/issues/234)) ([f9ef7ea](https://github.com/pentacore/Laravel-Typefinder/commit/f9ef7ea6460a089d0fedb7825305d38d85b1fd99))

## [8.4.0](https://github.com/pentacore/Laravel-Typefinder/compare/v8.3.2...v8.4.0) (2026-11-25)

### Features

* prefix request type names with the key of a keyed requests path ([#223](https://github.com/pentacore/Laravel-Typefinder/issues/223)) ([c3a6aa2](https://github.com/pentacore/Laravel-Typefinder/commit/c3a6aa2522e40e430d7eee106dd77be6a2fecdee))

### Bug Fixes

* broadcasting payload, name and abstract-class audit fixes ([#216](https://github.com/pentacore/Laravel-Typefinder/issues/216)) ([ad8d34e](https://github.com/pentacore/Laravel-Typefinder/commit/ad8d34e0c27ae2cea841bc2819edca5ff47e8eb3))
* emit relation keys snake-cased as toArray() serialises them ([#224](https://github.com/pentacore/Laravel-Typefinder/issues/224)) ([4dbba24](https://github.com/pentacore/Laravel-Typefinder/commit/4dbba24c0a06229e0c7c5d58a0e2601b972b34cd))
* honour models.include_relationships ([6adb5a4](https://github.com/pentacore/Laravel-Typefinder/commit/6adb5a48d25e587c077ccef068f1b224285942cc))
* merge type imports from the same module into one line ([#225](https://github.com/pentacore/Laravel-Typefinder/issues/225)) ([f4b3096](https://github.com/pentacore/Laravel-Typefinder/commit/f4b3096c1bca35e5a94a9955e4c1ceefc9f7f9e8))
* model audit (morph targets, column and cast types, visibility, overrides, accessors, pivots) ([#221](https://github.com/pentacore/Laravel-Typefinder/issues/221)) ([669877b](https://github.com/pentacore/Laravel-Typefinder/commit/669877bf4651d57a2034cdd190db56b43466a291))
* pipeline audit fixes for incremental runs, output pruning, reporting and the watch worker ([#215](https://github.com/pentacore/Laravel-Typefinder/issues/215)) ([b794cec](https://github.com/pentacore/Laravel-Typefinder/commit/b794cecc321f334db6a832fe531568fd4af3ddc5))
* quote non-identifier keys and escape string literals in every renderer ([dccee19](https://github.com/pentacore/Laravel-Typefinder/commit/dccee197fd632a2f0d1c6520bbe996627ff72a7e))
* regen on file create/delete, show generator errors, map container paths in Vite plugin ([a9cf071](https://github.com/pentacore/Laravel-Typefinder/commit/a9cf071201c17fdef7c47dd58081e192c09b2708))
* request confirmation keys, nullable items, array:keys shapes and override keys ([#217](https://github.com/pentacore/Laravel-Typefinder/issues/217)) ([14a5cf6](https://github.com/pentacore/Laravel-Typefinder/commit/14a5cf631b117e8f4da0cc4ad25803000709e37f))
* request rule typing — normalise rules once, rule objects, in values, Rule::when ([#212](https://github.com/pentacore/Laravel-Typefinder/issues/212)) ([4e9c893](https://github.com/pentacore/Laravel-Typefinder/commit/4e9c89314c4885b75373582a092a61e20babd4db))
* resources, Inertia pages, PHPDoc mapping and helpers audit ([#219](https://github.com/pentacore/Laravel-Typefinder/issues/219)) ([ec3c2dd](https://github.com/pentacore/Laravel-Typefinder/commit/ec3c2dd80bbdbfde6802d75f27ff838b7a16d0c0))
* run a full regen when a migration changes in the Vite plugin ([#218](https://github.com/pentacore/Laravel-Typefinder/issues/218)) ([a4ec86b](https://github.com/pentacore/Laravel-Typefinder/commit/a4ec86b37f3f756139533af08a9e162e189bb712))
* time out a hung regen and keep a queued full regen full in the Vite plugin ([fd52c2d](https://github.com/pentacore/Laravel-Typefinder/commit/fd52c2de40db3ff2e9766fb427efb58f858cbdd9))
* trim trailing slashes without a backtracking regex in the Vite plugin ([#229](https://github.com/pentacore/Laravel-Typefinder/issues/229)) ([2ae5ce3](https://github.com/pentacore/Laravel-Typefinder/commit/2ae5ce3afd4e8d4500ce3fd79dc08ac7b8c8dcbf))

### Dependencies and Other Build Updates

* commit package-lock.json with each release ([6a65e9a](https://github.com/pentacore/Laravel-Typefinder/commit/6a65e9ad15753fd413218a54018f9ff9acc505cb))

## [8.3.2](https://github.com/pentacore/Laravel-Typefinder/compare/v8.3.1...v8.3.2) (2026-11-25)

### Bug Fixes

* merge imports per module and lint the generated output in CI ([c49dacd](https://github.com/pentacore/Laravel-Typefinder/commit/c49dacd63ac3a4c1c7cea054fe4dfe575f63632e)), closes [#214](https://github.com/pentacore/Laravel-Typefinder/issues/214)
* merge imports per module and lint the generated output in CI ([#226](https://github.com/pentacore/Laravel-Typefinder/issues/226)) ([7e5001d](https://github.com/pentacore/Laravel-Typefinder/commit/7e5001d15c971e7b514f824d684bd5e82f962213)), closes [#214](https://github.com/pentacore/Laravel-Typefinder/issues/214)

## [8.3.1](https://github.com/pentacore/Laravel-Typefinder/compare/v8.3.0...v8.3.1) (2026-11-25)

### Bug Fixes

* declare T on a morphTo model with no inverse relation ([5737b38](https://github.com/pentacore/Laravel-Typefinder/commit/5737b388cbd8a1424390dc70030b14b81714cdea))

## [8.3.0](https://github.com/pentacore/Laravel-Typefinder/compare/v8.2.5...v8.3.0) (2026-11-23)

### Features

* let a [@query](https://github.com/query) tag on a spread tag the keys it brings in ([11e053f](https://github.com/pentacore/Laravel-Typefinder/commit/11e053f577d17593f4aae23a5d59398379b2e6a8))

### Bug Fixes

* type a prohibited request key as never ([c482993](https://github.com/pentacore/Laravel-Typefinder/commit/c482993c0ea5ebc589553183bcc85488f024b5c1))

## [8.2.5](https://github.com/pentacore/Laravel-Typefinder/compare/v8.2.4...v8.2.5) (2026-11-22)

### Bug Fixes

* name the exception when a skip or failure message is empty ([6059fb5](https://github.com/pentacore/Laravel-Typefinder/commit/6059fb530b0395c1b03c0674866cc4ea5a96b99d))

## [8.2.4](https://github.com/pentacore/Laravel-Typefinder/compare/v8.2.3...v8.2.4) (2026-11-16)

### Bug Fixes

* answer each watch request in a fresh process so edited classes are read again ([#124](https://github.com/pentacore/Laravel-Typefinder/issues/124)) ([3d7f7b2](https://github.com/pentacore/Laravel-Typefinder/commit/3d7f7b263fb1fde0e7f72ff34dae113d077f9bde))
* let Rule::in() and in: narrow a field wherever they sit in the rule list ([#122](https://github.com/pentacore/Laravel-Typefinder/issues/122)) ([5e9556c](https://github.com/pentacore/Laravel-Typefinder/commit/5e9556c37546a8707d63939b45a67f5e91dd1a60))
* make a column with a default optional on the Create type ([#123](https://github.com/pentacore/Laravel-Typefinder/issues/123)) ([cbe88a2](https://github.com/pentacore/Laravel-Typefinder/commit/cbe88a2d3dd60b25e02c3475011057462891fcd5))

## [8.2.3](https://github.com/pentacore/Laravel-Typefinder/compare/v8.2.2...v8.2.3) (2026-11-11)

### Bug Fixes

* keep the extraction cache usable after a --check run ([#118](https://github.com/pentacore/Laravel-Typefinder/issues/118)) ([30a9ef6](https://github.com/pentacore/Laravel-Typefinder/commit/30a9ef6433f09fb5c80727b6b272f883d1a5cec5))
* narrow the type of Rule::enum() with only() or except() ([#117](https://github.com/pentacore/Laravel-Typefinder/issues/117)) ([79e6c0f](https://github.com/pentacore/Laravel-Typefinder/commit/79e6c0f3fc87b5644a81b16fb43d63ae9a3db417))

## [8.2.2](https://github.com/pentacore/Laravel-Typefinder/compare/v8.2.1...v8.2.2) (2026-11-11)

### Bug Fixes

* fail --only runs when a file cannot be extracted ([#115](https://github.com/pentacore/Laravel-Typefinder/issues/115)) ([1eac6f2](https://github.com/pentacore/Laravel-Typefinder/commit/1eac6f20667c44f4fbae14557ee3abea2a30665b))
* run full and incremental generation through one pipeline ([#110](https://github.com/pentacore/Laravel-Typefinder/issues/110), [#111](https://github.com/pentacore/Laravel-Typefinder/issues/111), [#112](https://github.com/pentacore/Laravel-Typefinder/issues/112), [#113](https://github.com/pentacore/Laravel-Typefinder/issues/113), [#114](https://github.com/pentacore/Laravel-Typefinder/issues/114)) ([c202101](https://github.com/pentacore/Laravel-Typefinder/commit/c202101e7d53be20858ab09328fd22daa0074985))

## [8.2.1](https://github.com/pentacore/Laravel-Typefinder/compare/v8.2.0...v8.2.1) (2026-11-11)

### Bug Fixes

* read [@query](https://github.com/query) tags from the methods and classes rules() takes rules from ([#108](https://github.com/pentacore/Laravel-Typefinder/issues/108)) ([3069274](https://github.com/pentacore/Laravel-Typefinder/commit/3069274eb80d748299f3065b064e2d2af067873e))

## [8.2.0](https://github.com/pentacore/Laravel-Typefinder/compare/v8.1.0...v8.2.0) (2026-11-10)

### Features

* re-export companion types from the category barrels ([#104](https://github.com/pentacore/Laravel-Typefinder/issues/104)) ([37ab320](https://github.com/pentacore/Laravel-Typefinder/commit/37ab320c1190834449ca00185d8eb04174bb433f))

## [8.1.0](https://github.com/pentacore/Laravel-Typefinder/compare/v8.0.1...v8.1.0) (2026-11-10)

### Features

* emit rule keys tagged [@query](https://github.com/query) as a {Name}Query type ([#101](https://github.com/pentacore/Laravel-Typefinder/issues/101)) ([96326d9](https://github.com/pentacore/Laravel-Typefinder/commit/96326d9f29a6e13044542a5209c7d92151cc4180))

### Bug Fixes

* type present keys as required and sometimes keys as optional in form requests ([#102](https://github.com/pentacore/Laravel-Typefinder/issues/102), [#103](https://github.com/pentacore/Laravel-Typefinder/issues/103)) ([b5a71a4](https://github.com/pentacore/Laravel-Typefinder/commit/b5a71a4d0c88a6f42cdef342e906fe8a52caf9c8))

## [8.0.1](https://github.com/pentacore/Laravel-Typefinder/compare/v8.0.0...v8.0.1) (2026-11-10)

### Bug Fixes

* apply the ignore and backed-enum filters to incremental runs ([#98](https://github.com/pentacore/Laravel-Typefinder/issues/98)) ([6318507](https://github.com/pentacore/Laravel-Typefinder/commit/6318507f656cad32fd84ab0395f34c3a291d1826))

## [8.0.0](https://github.com/pentacore/Laravel-Typefinder/compare/v7.1.0...v8.0.0) (2026-11-10)

### ⚠ BREAKING CHANGES

* a resource whose undocumented toArray() returns parts of documented helper methods or of a documented parent toArray() is now typed from the composed shape instead of the name convention or the parent's doc. Add an explicit @return array{…} to toArray() or #[TypefinderResource(model: Model::class)] to control the type.

### Features

* compose resource shapes from documented helper methods in toArray() ([b90ecd0](https://github.com/pentacore/Laravel-Typefinder/commit/b90ecd0d6fe69d206aa2d45f24999d2ca44d88ce))
* compose resource shapes from returned array parts ([8767857](https://github.com/pentacore/Laravel-Typefinder/commit/8767857292c9f5bb0d129c3da745c70af27efa72))
* report model-typed resource drift during generation ([696a256](https://github.com/pentacore/Laravel-Typefinder/commit/696a2566dc8a4a26741625601dc71757c3cb38a7))
* warn when a model-typed resource's toArray() keys drift from the model ([4972768](https://github.com/pentacore/Laravel-Typefinder/commit/4972768fddc433f496c0ecbd2d362669ca3f0094))

### Bug Fixes

* emit inherited relations and $appends; skip abstract and ignored models ([#93](https://github.com/pentacore/Laravel-Typefinder/issues/93), [#94](https://github.com/pentacore/Laravel-Typefinder/issues/94), [#97](https://github.com/pentacore/Laravel-Typefinder/issues/97), [#98](https://github.com/pentacore/Laravel-Typefinder/issues/98)) ([92b5ab3](https://github.com/pentacore/Laravel-Typefinder/commit/92b5ab30673f1f28a9fc5a3b9a28775e0d531fb2))
* read unless(), whenNull(), whenAppended(), transform() and mergeUnless() as conditional ([83d6c03](https://github.com/pentacore/Laravel-Typefinder/commit/83d6c0354194352b49f9dc5cbf62e8b1fbf7ae7f))

## [7.1.0](https://github.com/pentacore/Laravel-Typefinder/compare/v7.0.0...v7.1.0) (2026-11-10)

### Features

* read literal array keys returned by toArray() ([95e013a](https://github.com/pentacore/Laravel-Typefinder/commit/95e013a1c5713813f608a4944196d2a38b0f111d))
* report resource and page key drift during generation ([d2703d5](https://github.com/pentacore/Laravel-Typefinder/commit/d2703d5a87f3476bf8d53856fa599e3d8b4222ee))
* warn when Inertia::render props drift from #[TypefinderPage] ([ce5b795](https://github.com/pentacore/Laravel-Typefinder/commit/ce5b79532fb7c5eee5a40d3cd2836c982ea16f20))
* warn when toArray() keys drift from the declared resource shape ([5b9439d](https://github.com/pentacore/Laravel-Typefinder/commit/5b9439d85bc24a99439584e4d0044a1151bfe56b))

### Bug Fixes

* emit request rules nested deeper than one level as nested types ([#88](https://github.com/pentacore/Laravel-Typefinder/issues/88)) ([9087aeb](https://github.com/pentacore/Laravel-Typefinder/commit/9087aeb41f023b9472a7c87d5671c59bf7033ff7))

## [7.0.0](https://github.com/pentacore/Laravel-Typefinder/compare/v6.0.0...v7.0.0) (2026-11-10)

### ⚠ BREAKING CHANGES

* a resource whose toArray() documents @return array{…} and has no #[TypefinderResource] attribute is now typed from that shape instead of the same-named model. Add #[TypefinderResource(model: Model::class)] to keep the previous type.

### Features

* add --strict to fail generation on any warning ([1ef0279](https://github.com/pentacore/Laravel-Typefinder/commit/1ef0279430d93d25e0d911158a6d418f2e109c32))
* add ParsedSource for reading docblocks and name context from disk ([e0ba8c3](https://github.com/pentacore/Laravel-Typefinder/commit/e0ba8c32fb59dc66459a92f122494a1bfdd9d592))
* map PHPDoc array shapes on toArray() to a TypeScript type tree ([19b5e58](https://github.com/pentacore/Laravel-Typefinder/commit/19b5e588133868610eaa8e7abe0d5b9fd5aaf225))
* print generation warnings in plain console output ([1aea6e9](https://github.com/pentacore/Laravel-Typefinder/commit/1aea6e9b5dd6c8b30a1822d9bf076e32be3a2bee))
* read PHPDoc shapes from toArray() provided by a trait ([d5cd020](https://github.com/pentacore/Laravel-Typefinder/commit/d5cd0205675f0872a6ca244ac0f519de7f227b9d))
* render PHPDoc-derived resource shapes ([aff03be](https://github.com/pentacore/Laravel-Typefinder/commit/aff03be5559264a7837e4ea182aebb3ee98d0c48))
* type JSON resources from PHPDoc array shapes on toArray() ([c510b79](https://github.com/pentacore/Laravel-Typefinder/commit/c510b79208fd9816646e997d69f908eb7e7afe97))

### Bug Fixes

* allow importing PHPDoc aliases from traits ([2264b74](https://github.com/pentacore/Laravel-Typefinder/commit/2264b741acb18cb30de0c48b22ccb8fcced9671b))
* allow mutual [@phpstan-import-type](https://github.com/phpstan-import-type) between classes ([abf2a47](https://github.com/pentacore/Laravel-Typefinder/commit/abf2a478cbe946c6ecde31f5ccd1878f7012f75d))
* explain --strict failures in JSON errors and tidy flag docs ([eb40f84](https://github.com/pentacore/Laravel-Typefinder/commit/eb40f84adc23ee3330d6e501aa807fc9c8cdb87f))
* only warn for casts with no mapping, not explicit unknown mappings ([30b5be2](https://github.com/pentacore/Laravel-Typefinder/commit/30b5be28621d13fc53d7da6997409d69e44b2021))
* resolve imported PHPDoc aliases one at a time ([677e780](https://github.com/pentacore/Laravel-Typefinder/commit/677e780bf3783b95d2fe4854e62842104f6eba8a))
* resolve namespace-less classes in PHPDoc shapes ([58bb2cc](https://github.com/pentacore/Laravel-Typefinder/commit/58bb2cc2696c669df1828760b1cfc16976f9a4fe))
* resolve parameterised and missing built-in casts before warning ([5b99758](https://github.com/pentacore/Laravel-Typefinder/commit/5b997589d15685e9071e7085e106211948661ec7))
* warn when a model cast falls back to unknown ([9ac14e8](https://github.com/pentacore/Laravel-Typefinder/commit/9ac14e8ac6b70776bb107fffa27b0baba4fadacd))

## [6.0.0](https://github.com/pentacore/Laravel-Typefinder/compare/v5.0.2...v6.0.0) (2026-11-09)

### ⚠ BREAKING CHANGES

* typefinder:generate (and the Vite build that runs it) now
fails when two classes in one category share a short class name, instead of
silently overwriting one generated type. Rename one class, mark it
#[TypefinderIgnore], or narrow that category's paths.

### Features

* add resources.infer_from_model_name; infer only from generated models ([#68](https://github.com/pentacore/Laravel-Typefinder/issues/68)) ([a67bb8f](https://github.com/pentacore/Laravel-Typefinder/commit/a67bb8f851246c759ef870ac595b7bc39ffae19a))
* merge #[TypefinderPage] entries per component; refresh pages.d.ts incrementally ([#73](https://github.com/pentacore/Laravel-Typefinder/issues/73)) ([2a2419f](https://github.com/pentacore/Laravel-Typefinder/commit/2a2419faa1acb317a0eeadf45a050ac3a40dfad1))

### Bug Fixes

* declare PaginationLink and allow null page bounds in helpers.d.ts ([#76](https://github.com/pentacore/Laravel-Typefinder/issues/76)) ([c46a7d8](https://github.com/pentacore/Laravel-Typefinder/commit/c46a7d869f7f9e2596565590f591554569978860))
* drop self-import for self-referencing model relations ([#76](https://github.com/pentacore/Laravel-Typefinder/issues/76)) ([6bbd77d](https://github.com/pentacore/Laravel-Typefinder/commit/6bbd77d88146c7b56a630d8a6e9a7d51c5cbe8a5))
* emit real TypeScript for array/list rules and structured wildcard items ([#74](https://github.com/pentacore/Laravel-Typefinder/issues/74)) ([e5843d8](https://github.com/pentacore/Laravel-Typefinder/commit/e5843d8291dd03d82edbc1075991aed0dc2884bb))
* explain --check failures when the output directory is missing ([#70](https://github.com/pentacore/Laravel-Typefinder/issues/70)) ([2efe174](https://github.com/pentacore/Laravel-Typefinder/commit/2efe1748b117e9e65fdd5744dda249a4fe3a8c29))
* fail when two classes would emit the same type name ([#72](https://github.com/pentacore/Laravel-Typefinder/issues/72)) ([41fd12e](https://github.com/pentacore/Laravel-Typefinder/commit/41fd12e7039d1e54a5cc39ea8d6edbbae88d5e77))
* make duplicate type names a hard failure and cover re-extraction ([#72](https://github.com/pentacore/Laravel-Typefinder/issues/72)) ([b60d676](https://github.com/pentacore/Laravel-Typefinder/commit/b60d676945347efe0ba2c074672a0c8212aa0656))
* make generated output order deterministic across filesystems and runs ([#71](https://github.com/pentacore/Laravel-Typefinder/issues/71)) ([308b912](https://github.com/pentacore/Laravel-Typefinder/commit/308b912fdbcbd746b746b0d220596d079abe8145))
* remove stale output for changed or deleted files in incremental runs ([051c29d](https://github.com/pentacore/Laravel-Typefinder/commit/051c29d9d39a5213c23df3f8aab0e6837026f620))
* resolve class-strings in attribute shapes relative to the output file ([#75](https://github.com/pentacore/Laravel-Typefinder/issues/75)) ([4a571f4](https://github.com/pentacore/Laravel-Typefinder/commit/4a571f4c365e10f70ab8c93ca86dac4e4a0c21db))
* stop duplicating pivot timestamp columns ([#76](https://github.com/pentacore/Laravel-Typefinder/issues/76)) ([e2b3e36](https://github.com/pentacore/Laravel-Typefinder/commit/e2b3e3668abe936101bc2996afbdc92150126a65))

### Dependencies and Other Build Updates

* **deps-dev:** bump handlebars ([84d3378](https://github.com/pentacore/Laravel-Typefinder/commit/84d33784e27f330ed99694889bd5bf8d3a4ccdf6))
* **deps-dev:** bump the npm-minor-patch group across 1 directory with 4 updates ([f056b05](https://github.com/pentacore/Laravel-Typefinder/commit/f056b05e7bb3cc06c53df1d31f7d94a2129c2c61))
* **deps-dev:** bump the npm-minor-patch group with 3 updates ([f9d210b](https://github.com/pentacore/Laravel-Typefinder/commit/f9d210b3e188229c4b37dbb45ea97ce0a874ce5a))
* **deps-dev:** bump typescript-eslint ([3c818ed](https://github.com/pentacore/Laravel-Typefinder/commit/3c818ed534a037035f771c7d461aeafcd3cdd98e))
* **deps-dev:** bump typescript-eslint ([6c7ec37](https://github.com/pentacore/Laravel-Typefinder/commit/6c7ec378477b6aaae13adb5d926949e851030db9))
* **deps:** bump npm to 11.21.2 to patch bundled undici, ip-address, postcss-selector-parser, brace-expansion ([04b051c](https://github.com/pentacore/Laravel-Typefinder/commit/04b051c5c34a2ec806c1874bf1ec12e29811c874))
* **deps:** bump the npm_and_yarn group across 1 directory with 2 updates ([3bf4361](https://github.com/pentacore/Laravel-Typefinder/commit/3bf4361d18e6fc327d21a6cd9dcaa906b613ba19))

## [5.0.2](https://github.com/pentacore/Laravel-Typefinder/compare/v5.0.1...v5.0.2) (2026-10-12)

### Bug Fixes

* resolve class names from tokens so comments can't hijack them ([#60](https://github.com/pentacore/Laravel-Typefinder/issues/60)) ([e866d5a](https://github.com/pentacore/Laravel-Typefinder/commit/e866d5af4f9bac5a212cceb2162800e25d412c8f))

## [5.0.1](https://github.com/pentacore/Laravel-Typefinder/compare/v5.0.0...v5.0.1) (2026-10-05)

### Dependencies and Other Build Updates

* **deps-dev:** bump phpunit/phpunit to ^13.0 ([f5b998f](https://github.com/pentacore/Laravel-Typefinder/commit/f5b998f3d3fcf34f309522a67b479a6444ca0f4c))
* **deps:** bump actions/setup-node from 6 to 7 ([2632edd](https://github.com/pentacore/Laravel-Typefinder/commit/2632eddf37f94d9173b9d49f4826f9da58177174))
* **deps:** bump npm dependencies to latest (vite 8, vitest 5, semantic-release plugins) ([0a1dd23](https://github.com/pentacore/Laravel-Typefinder/commit/0a1dd23a16e60cadba6ee13310dbf9ae4112b5c5))

## [5.0.0](https://github.com/pentacore/Laravel-Typefinder/compare/v4.2.3...v5.0.0) (2026-07-07)

### ⚠ BREAKING CHANGES

* Laravel 11 (illuminate ^11.0) is no longer supported.
The minimum supported version is now Laravel 12. Update to Laravel 12 or
13 before upgrading this package.

### Features

* drop support for Laravel 11 and php 8.3 ([fb2e16f](https://github.com/pentacore/Laravel-Typefinder/commit/fb2e16ff25fe0f8c8217a51c164c596ea4a60d8c))

### Bug Fixes

* **request:** fold wildcard validation rules into array-of-objects ([86e0427](https://github.com/pentacore/Laravel-Typefinder/commit/86e04271dd03893f98dab636af4a7d956c87e770))

### Dependencies and Other Build Updates

* **deps-dev:** bump @semantic-release/github from 12.0.6 to 12.0.9 ([c0d59d1](https://github.com/pentacore/Laravel-Typefinder/commit/c0d59d1466483618519e1707cdad849a8f03d6f5))
* **deps-dev:** bump eslint from 10.2.1 to 10.3.0 ([71b1489](https://github.com/pentacore/Laravel-Typefinder/commit/71b14890d36b935dcf51a71a51b7e907d2fb54cf))
* **deps-dev:** bump fast-uri ([95b52c6](https://github.com/pentacore/Laravel-Typefinder/commit/95b52c6ea7cfe18d2e99f2f6f8b4ecb509fd7be1))
* **deps-dev:** bump semantic-release from 24.2.9 to 25.0.3 ([c759a5f](https://github.com/pentacore/Laravel-Typefinder/commit/c759a5fa54b433d759f4de9cacf309a2e2145ea4))
* **deps-dev:** bump typescript-eslint from 8.59.0 to 8.59.2 ([2c959f2](https://github.com/pentacore/Laravel-Typefinder/commit/2c959f2f53afcabeea6ef8c968229f59e7ac392a))
* **deps-dev:** bump typescript-eslint from 8.59.2 to 8.63.0 ([41e0f03](https://github.com/pentacore/Laravel-Typefinder/commit/41e0f03fbce2e36b94e768e3d2fce1b30188b44f))
* **deps-dev:** bump vite in /packages/vite-plugin-laravel-typefinder ([673215f](https://github.com/pentacore/Laravel-Typefinder/commit/673215f06181b083ae93ed2cf907bf41aed60a99))
* **deps-dev:** bump vite-plugin-dts ([24f3dcd](https://github.com/pentacore/Laravel-Typefinder/commit/24f3dcde63315a2246c4102abb55374db6ed34a4))
* **deps-dev:** bump vite-plugin-dts from 4.5.4 to 5.0.3 ([9de58dd](https://github.com/pentacore/Laravel-Typefinder/commit/9de58ddb83f13333562967864f39bd0301498635))
* **deps-dev:** bump vitest from 4.1.5 to 4.1.10 ([95bfa0f](https://github.com/pentacore/Laravel-Typefinder/commit/95bfa0fc7a3488ef5e10779a6845e97f80c97ea7))
* **deps:** bump actions/cache from 5 to 6 ([14e7ea4](https://github.com/pentacore/Laravel-Typefinder/commit/14e7ea4ec15af937413a2f9aeb467971d8c1b777))
* **deps:** bump actions/checkout from 6 to 7 ([fc5dcd7](https://github.com/pentacore/Laravel-Typefinder/commit/fc5dcd782964dc284e9538f7385ee0ca8a35694d))
* **deps:** bump actions/dependency-review-action from 4 to 5 ([7e07fcb](https://github.com/pentacore/Laravel-Typefinder/commit/7e07fcb64826416c604f4661df8367dba489f884))
* **deps:** bump codecov/codecov-action from 6 to 7 ([feb88d0](https://github.com/pentacore/Laravel-Typefinder/commit/feb88d0716a9a2cde0805c69b64a156eb014b69d))

## [4.2.3](https://github.com/pentacore/Laravel-Typefinder/compare/v4.2.2...v4.2.3) (2026-05-08)

### Bug Fixes

* **broadcast:** resolve channel templating for parent ctor-promoted readonly props ([4c33a9b](https://github.com/pentacore/Laravel-Typefinder/commit/4c33a9bcab10118128ca462e89c129647d698d39))
* **broadcast:** use Closure::bind for readonly prefill on PHP 8.3 ([ebc84aa](https://github.com/pentacore/Laravel-Typefinder/commit/ebc84aa2e7c001629ad0d8ae28444e9b3ce9bf08))

## [4.2.2](https://github.com/pentacore/Laravel-Typefinder/compare/v4.2.1...v4.2.2) (2026-05-07)

### Bug Fixes

* emit type declarations at dist/index.d.ts and order exports correctly ([6efae7a](https://github.com/pentacore/Laravel-Typefinder/commit/6efae7af29f4cf4a7ab67ffba176128c5558a4d5))

## [4.2.1](https://github.com/pentacore/Laravel-Typefinder/compare/v4.2.0...v4.2.1) (2026-04-22)

### Bug Fixes

* rollupTypes broke ([5e8ccb7](https://github.com/pentacore/Laravel-Typefinder/commit/5e8ccb748d12e7bea0ae6a04718330471a6199b7))

### Dependencies and Other Build Updates

* **deps-dev:** bump @semantic-release/exec from 6.0.3 to 7.1.0 ([27ebfa7](https://github.com/pentacore/Laravel-Typefinder/commit/27ebfa78421bce40de3b6221ed99d0c987da26d6))
* **deps-dev:** bump @semantic-release/github from 11.0.6 to 12.0.6 ([8b8adfd](https://github.com/pentacore/Laravel-Typefinder/commit/8b8adfddf0e43f5e818e47e53d16d8281fedd501))
* **deps-dev:** bump @semantic-release/npm from 12.0.2 to 13.1.5 ([1d0483a](https://github.com/pentacore/Laravel-Typefinder/commit/1d0483a99870edb9683a2b45299f7fb2ef6fedb6))
* **deps-dev:** bump conventional-changelog-conventionalcommits ([54a3a12](https://github.com/pentacore/Laravel-Typefinder/commit/54a3a126935d707eebfa627be22a7bc22110d77f))
* **deps-dev:** update orchestra/testbench requirement ([021d00a](https://github.com/pentacore/Laravel-Typefinder/commit/021d00a6576f56e3c73013d1478882fbb156b211))

## [4.2.0](https://github.com/pentacore/Laravel-Typefinder/compare/v4.1.0...v4.2.0) (2026-04-17)

### Features

* add --only= option to typefinder:generate for incremental regen ([7937f18](https://github.com/pentacore/Laravel-Typefinder/commit/7937f18fef1549e447dc0b5d55586ae33379c10e))
* add CacheKeyFactory for composer.lock and config hashing ([8c3c3c1](https://github.com/pentacore/Laravel-Typefinder/commit/8c3c3c1733aa136d70a65e0bce1c58ad76e0a9d5))
* add compileMatcher using picomatch ([7aa4353](https://github.com/pentacore/Laravel-Typefinder/commit/7aa435331168b0717390bcc5948c79ecf95ef289))
* add ExtractionCache with mtime/size and top-level hash invalidation ([5dcad4a](https://github.com/pentacore/Laravel-Typefinder/commit/5dcad4a19f838b4783a2ce29489b2b3ac739a1e3))
* add Generator::generatePaths() for incremental regeneration ([8dda433](https://github.com/pentacore/Laravel-Typefinder/commit/8dda433532236b763299ab025d38ccd9ab80f7d4))
* add ProtocolCodec for NDJSON wire format ([2013048](https://github.com/pentacore/Laravel-Typefinder/commit/201304863f6fe81fa8702edeb7d3e07f069b494a))
* add typefinder:watch skeleton with NDJSON handshake ([7deffdf](https://github.com/pentacore/Laravel-Typefinder/commit/7deffdfece7e5aba08817c26185aaddc4a8fbfe1))
* add Watcher class with handshake, regen dispatch, and coalesce ([b7ded34](https://github.com/pentacore/Laravel-Typefinder/commit/b7ded34536b6cd47aa61dd35dc69494251cd8626))
* clean SIGTERM/SIGINT shutdown in typefinder:watch ([3ef830e](https://github.com/pentacore/Laravel-Typefinder/commit/3ef830ef137c2521f2475a933642f08d727e9dda))
* populate extraction cache during full regen ([5964aff](https://github.com/pentacore/Laravel-Typefinder/commit/5964aff2afd9d8694dc169a2d7e448c9880a1524))
* rewrite Vite plugin to drive typefinder:watch via Watcher ([69e9435](https://github.com/pentacore/Laravel-Typefinder/commit/69e9435df4cee29ed5de307d0e9c1ba15f013d2f))
* typefinder:watch regen loop dispatches to Generator::generatePaths ([943079a](https://github.com/pentacore/Laravel-Typefinder/commit/943079a9ddebbd86f1967ea159e7aa4127fb3b37))

### Bug Fixes

* evict stale entries from ExtractionCache on load and persist ([1e740a1](https://github.com/pentacore/Laravel-Typefinder/commit/1e740a1101f178be652733b3022bbacc803eaf46))
* harden ExtractionCache persist and add schema version ([ee8b1f8](https://github.com/pentacore/Laravel-Typefinder/commit/ee8b1f8746877f88a1fc664093c9427024553c86))
* use stream_select in WatchCommand so SIGTERM interrupts the stdin loop ([47d1253](https://github.com/pentacore/Laravel-Typefinder/commit/47d125348598b45b27d197a4ea56a81dbb515f01))

### Dependencies and Other Build Updates

* add vitest + picomatch; define watcher wire protocol types ([b515be2](https://github.com/pentacore/Laravel-Typefinder/commit/b515be2fe58601b7b28d5be9094a41a2d9184bf3))
* switch vite plugin from unbuild to vite library mode ([f6d8367](https://github.com/pentacore/Laravel-Typefinder/commit/f6d83675fdb809afaa7d727794e10f1492ac2a57))

## [4.1.0](https://github.com/pentacore/Laravel-Typefinder/compare/v4.0.2...v4.1.0) (2026-04-17)

### Features

* warn when a model column type cannot be resolved to a TS type ([9a5b25d](https://github.com/pentacore/Laravel-Typefinder/commit/9a5b25d645ce00226543546a84a84ad5e217bf92))

### Bug Fixes

* avoid duplicate | null when an override or cast already includes null ([779be36](https://github.com/pentacore/Laravel-Typefinder/commit/779be36693fda109151015a584cbe30d3ea64531))
* emit Record<string, never> for empty broadcast/request types to satisfy eslint ([93585f9](https://github.com/pentacore/Laravel-Typefinder/commit/93585f9b56c3f0c2af5133a519797f06d01ef02f))
* emit Record<string, never> for fully guarded model Create/Update shapes ([b92a672](https://github.com/pentacore/Laravel-Typefinder/commit/b92a6723651af67b34b5bbfb96775f2da5910bef))
* make it more clear that the Paginated types are for resources, and add type for paginated models ([2798ee6](https://github.com/pentacore/Laravel-Typefinder/commit/2798ee6ba1932116c81ac236427ef416b40ce39b))
* recognise PostgreSQL pg_type names and MySQL int/year/bit/varbinary in column type map ([91b3f1d](https://github.com/pentacore/Laravel-Typefinder/commit/91b3f1d0fa4e0b309c17195850b67fb4e2a4f191))
* skip InteractsWithSockets-injected properties from broadcast event payloads ([72d0fc3](https://github.com/pentacore/Laravel-Typefinder/commit/72d0fc3405efbb60e13a44be516bd4d294b0aee4))

## [4.0.2](https://github.com/pentacore/Laravel-Typefinder/compare/v4.0.1...v4.0.2) (2026-04-16)

### Bug Fixes

* convert boost guidelines + skill to blade templates, wire up publish tags, minor cleanup ([f8994da](https://github.com/pentacore/Laravel-Typefinder/commit/f8994da165f7e75eb9b628c56366f6663e1e7a58))

## [4.0.1](https://github.com/pentacore/Laravel-Typefinder/compare/v4.0.0...v4.0.1) (2026-04-16)

### Bug Fixes

* move Laravel Boost guidelines to repo root for discovery ([f0cd27b](https://github.com/pentacore/Laravel-Typefinder/commit/f0cd27b166a9789e05759050c075735d678fb8ff))

## [4.0.0](https://github.com/pentacore/Laravel-Typefinder/compare/v3.0.1...v4.0.0) (2026-04-15)

### ⚠ BREAKING CHANGES

* ship vite plugin as ESM-only (drop CJS)
* fold pivots into models/ directory, drop pivots category

### Features

* opt-in as-const enum emission via typefinder.enums.emit_values ([b8d64f8](https://github.com/pentacore/Laravel-Typefinder/commit/b8d64f88ef52f26077fb257afbf885ffef42e00a))

### Bug Fixes

* harden NullSafeProxy, reset cast registry between tests, finally-clean check temp dir, cache resource model lookup ([4eb2ff1](https://github.com/pentacore/Laravel-Typefinder/commit/4eb2ff1003af3b6a9d51841bdfb15f1d8fd257a0))

### Code Refactoring

* fold pivots into models/ directory, drop pivots category ([ec43a72](https://github.com/pentacore/Laravel-Typefinder/commit/ec43a7262d7a9b3c8e3328e2891ef44b7c189735))
* ship vite plugin as ESM-only (drop CJS) ([f423c8d](https://github.com/pentacore/Laravel-Typefinder/commit/f423c8d1e531f333f8c6e05b10ce0a89fb510741))

## [3.0.1](https://github.com/pentacore/Laravel-Typefinder/compare/v3.0.0...v3.0.1) (2026-04-14)

### Bug Fixes

* publish npm package via OIDC trusted publisher instead of NPM_TOKEN ([7cb6344](https://github.com/pentacore/Laravel-Typefinder/commit/7cb63441bddbe8f52ee3eb7d68dda3f096d8ac5a))

## [3.0.0](https://github.com/pentacore/Laravel-Typefinder/compare/v2.0.0...v3.0.0) (2026-04-14)

### ⚠ BREAKING CHANGES

* replace HasTypeDefinition contract with TypefinderCast attribute + facade registry

### Features

* add --check flag to typefinder:generate ([9598bad](https://github.com/pentacore/Laravel-Typefinder/commit/9598baddd43cd0d262475dd67f0029844f766f22))
* add ResourceExtractor with three declaration tiers ([64aa65a](https://github.com/pentacore/Laravel-Typefinder/commit/64aa65affdf91412727c22daa0959c57b36c78c3))
* add TypefinderResource attribute ([4c32c60](https://github.com/pentacore/Laravel-Typefinder/commit/4c32c60cce5bcd5b4eecd5842f494b2399bf3462))
* render JSON resources and response-helper types ([018d1fd](https://github.com/pentacore/Laravel-Typefinder/commit/018d1fd6b4ac76411c77f77c5c684c1b9f6dee26))
* wire resource extraction and always-on helpers emission ([2ced7d2](https://github.com/pentacore/Laravel-Typefinder/commit/2ced7d2d192ccefe7c5baebd7ffd6b9f7a68e280))

### Code Refactoring

* replace HasTypeDefinition contract with TypefinderCast attribute + facade registry ([b7283e5](https://github.com/pentacore/Laravel-Typefinder/commit/b7283e5439f4d3c782ebf0d23b1229d92a84567d))

## [2.0.0](https://github.com/pentacore/Laravel-Typefinder/compare/v1.3.0...v2.0.0) (2026-04-14)

### ⚠ BREAKING CHANGES

* remove HasTypeOverrides and HasWriteShapeContract traits

### Features

* add BroadcastExtractor with ShouldBroadcast discovery ([5836066](https://github.com/pentacore/Laravel-Typefinder/commit/5836066831f160583eaef84a9ed318b5d135402a))
* add ControllerExtractor for TypefinderPage attributes ([1898df1](https://github.com/pentacore/Laravel-Typefinder/commit/1898df151ca3efe6b9ff68f622b4197241d24b49))
* add TypefinderBroadcast attribute ([40b01a0](https://github.com/pentacore/Laravel-Typefinder/commit/40b01a0bd4e65823cf46bac0b2176f4a275ecd58))
* add TypefinderIgnore attribute to skip classes from generation ([1913d3e](https://github.com/pentacore/Laravel-Typefinder/commit/1913d3edc5bd1e34a6ee7ee7ae675e97a3c57c1c))
* add TypefinderOverrides and TypefinderWriteShape attributes ([600fc65](https://github.com/pentacore/Laravel-Typefinder/commit/600fc65f881c8b553176e5bbc9862db1057d8b80))
* add TypefinderPage attribute ([927df74](https://github.com/pentacore/Laravel-Typefinder/commit/927df745940b2bbbbb7092f0b57f2e6570f15839))
* honour TypefinderOverrides attribute on FormRequests ([ce26b5f](https://github.com/pentacore/Laravel-Typefinder/commit/ce26b5f7ceb5138b8d3051cc800186eaa0cf89a0))
* move default output_path to resources/js/typefinder ([e93f30d](https://github.com/pentacore/Laravel-Typefinder/commit/e93f30d6f5e945dd240c5b188cec530bfb5f4d8f))
* recover form request rules() via null-safe proxy with overrides fallback ([e43d1f9](https://github.com/pentacore/Laravel-Typefinder/commit/e43d1f91a92e190dc1dd85cf07ca53579fa32da4))
* render four broadcasting type maps ([de5dbf2](https://github.com/pentacore/Laravel-Typefinder/commit/de5dbf273f845c6fccf994a65517800fb3ef2996))
* render PageProps map from extracted page metadata ([6518af3](https://github.com/pentacore/Laravel-Typefinder/commit/6518af3cf3b65f76ff75c56d8f415c5d802af137))
* skip FormRequests whose rules() throws; emit warning instead ([bf184e7](https://github.com/pentacore/Laravel-Typefinder/commit/bf184e7b83dd24dbe0ea868aff669236520ead30))
* wire broadcasting extraction and writeBroadcasting in GenerateCommand ([95398fc](https://github.com/pentacore/Laravel-Typefinder/commit/95398fc518609fc3b04c997f122ea2c16896fa17))
* wire inertia extraction and writePages in GenerateCommand ([c382a6a](https://github.com/pentacore/Laravel-Typefinder/commit/c382a6a01d664b11e148364ab1af46e55755afc5))

### Code Refactoring

* remove HasTypeOverrides and HasWriteShapeContract traits ([37b8c54](https://github.com/pentacore/Laravel-Typefinder/commit/37b8c541c6d4b6d5d71bb463baa8b94dbbee7940))

## [1.3.0](https://github.com/pentacore/Laravel-Typefinder/compare/v1.2.0...v1.3.0) (2026-04-14)

### Features

* auto-append output path to .gitignore ([6c1003e](https://github.com/pentacore/Laravel-Typefinder/commit/6c1003e642fc2ff046e0f6e3d65121aa9a36c373))
* emit model Create/Update types in the same file as the read shape ([c6b5ebc](https://github.com/pentacore/Laravel-Typefinder/commit/c6b5ebc22b932bf4e4d713105a338876efc9b478))
* log class being parsed in debug mode for all extractors ([35a65b3](https://github.com/pentacore/Laravel-Typefinder/commit/35a65b3c95d3d877aebb86620b841e61223944f0))
* prepend auto-generated header to every emitted .d.ts file ([422c920](https://github.com/pentacore/Laravel-Typefinder/commit/422c92029e22021c77b4923c5f3b944ca900b0a5))

## [1.2.0](https://github.com/pentacore/Laravel-Typefinder/compare/v1.1.0...v1.2.0) (2026-04-14)

### Features

* add HasWriteShapeContract trait ([a14afb9](https://github.com/pentacore/Laravel-Typefinder/commit/a14afb931fd7d0e2a1633bdbaf59fa258cf822b1))
* add write-shape config keys ([33b4258](https://github.com/pentacore/Laravel-Typefinder/commit/33b4258caa52ffbab764d3e2fa623d936691f59d))
* emit Create/Update companion files when enabled ([7f339a5](https://github.com/pentacore/Laravel-Typefinder/commit/7f339a53d6264dc964a3f54026d9d8bc0436aff6))
* extract is_primary, is_server_filled, assignable_columns metadata ([450a511](https://github.com/pentacore/Laravel-Typefinder/commit/450a5118f03f747936f9a6368f66b7205d57ec49))
* render Create and Update companion types ([f261da1](https://github.com/pentacore/Laravel-Typefinder/commit/f261da123bdf94ff1764e42087146046d014a956))

### Bug Fixes

* fix docs ([e2dee63](https://github.com/pentacore/Laravel-Typefinder/commit/e2dee63c2600ac96b251ffdcbf4888e8606a5c7e))
* make write models default on ([f0d4fde](https://github.com/pentacore/Laravel-Typefinder/commit/f0d4fdeb920cd80653d8bf40e557a9ce68e1113f))

## [1.1.0](https://github.com/pentacore/Laravel-Typefinder/compare/v1.0.1...v1.1.0) (2026-04-14)

### Features

* drop support for PHP 8.2 ([0fa585f](https://github.com/pentacore/Laravel-Typefinder/commit/0fa585f4249361503e6b670eff093f812193afd3))
* sync composer.json version from semantic-release ([8f98520](https://github.com/pentacore/Laravel-Typefinder/commit/8f985205c29e78c8b0c918c4a01162e0cb5fb2f0))

### Bug Fixes

* update url's to match github repo ([2cde0d1](https://github.com/pentacore/Laravel-Typefinder/commit/2cde0d13f3df42bb83105f16602fc61b7a3b5f4b))

## [1.0.1](https://github.com/pentacore/Laravel-Typefinder/compare/v1.0.0...v1.0.1) (2026-04-14)

### Bug Fixes

* publish vite plugin with public access for scoped package ([66d48b2](https://github.com/pentacore/Laravel-Typefinder/commit/66d48b2220924993b80cdc675758c9f11c74089b))
* set publishConfig.access=public for scoped npm package ([1d63678](https://github.com/pentacore/Laravel-Typefinder/commit/1d63678e7341e33b05167e4ee6c5d054161d5fc2))

## 1.0.0 (2026-04-14)

### Features

* add sync-php-version script ([a6eaad7](https://github.com/pentacore/Laravel-Typefinder/commit/a6eaad7d8dacd85c6997e82b08885bbcf8a5ad13))
* add Version class ([00e36f1](https://github.com/pentacore/Laravel-Typefinder/commit/00e36f1719c75de17bf0d044fd25b5bbb7731894))

### Bug Fixes

* cleanup code ([01d3bc0](https://github.com/pentacore/Laravel-Typefinder/commit/01d3bc0a9db105f6fa56a204e30930cabc607e42))
* no need to publish boost files ([512451d](https://github.com/pentacore/Laravel-Typefinder/commit/512451d6dda90bc6a702fc211896c424acb1f33d))
* package-lock.json shouldnt be ignored ([cf5f03e](https://github.com/pentacore/Laravel-Typefinder/commit/cf5f03ec67dbf5d5f16fbcc4a8fe9eb9dbb8039d))
* replace PHP 8.5 pipe operator with nested calls for 8.2+ compat ([1be3ca6](https://github.com/pentacore/Laravel-Typefinder/commit/1be3ca6bfef9e6d2e57d58c9359844d7bf27fc73))

# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-04-13

### Added
- Initial release.
- `typefinder:generate` artisan command with `--debug` and `--json` output flags.
- Model type generation with DB schema, `$casts`, relationships (including polymorphic with generics), `$visible`/`$hidden` filtering, and `HasTypeOverrides` trait for manual overrides.
- Backed enum type generation (string and integer backing).
- Form Request type generation with rule mapping (string/number/boolean/array/file), `Rule::enum()`, `Rule::in()` → literal unions, `Rule::anyOf()` unions (Laravel 13+), `confirmed` field auto-generation, and nested object support.
- Pivot type generation for `belongsToMany` and `morphToMany` relationships.
- Barrel `index.d.ts` files per category and at the top level.
- `HasTypeDefinition` contract for custom cast type shapes.
- Selective-write: files are only rewritten when content changes; stale files are pruned.
- Vite plugin `@pentacore/vite-plugin-laravel-typefinder` with debounced HMR and single-flight queued runs.
- Laravel Boost guidelines and Claude Code skill at repo-root `resources/boost/`.
