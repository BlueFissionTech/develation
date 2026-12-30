<?php
namespace BlueFission\Services;

use BlueFission\Behavioral\Programmable;
use BlueFission\Behavioral\Traceable;
use BlueFission\Behavioral\Record;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\IBehavioral;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Utils\Util;
use BlueFission\Collections\Collection;
use BlueFission\Services\Mapping;
use BlueFission\Cli\Args;
use BlueFission\Cli\Args\OptionDefinition;
use BlueFission\Data\FileSystem;
use BlueFission\Val;
use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Obj;
use BlueFission\DevElation as Dev;
use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Handler;
use BlueFission\Exceptions\GatewayHaltException;
use BlueFission\Exceptions\DependencyResolutionException;
use BlueFission\Net\HTTP;
use Exception;

/**
 * Class Application
 * 
 * @package BlueFission\Services
 */
class Application extends Obj implements IConfigurable, IDispatcher, IBehavioral {
	use Programmable;
    use Traceable;

	/**
	 * Application instances grouped by concrete application class and name.
	 *
	 * @var array<class-string, array<string, Application>>
	 */
	private static $_instances = [];

	/**
	 * Current lifecycle phase used in dependency-resolution diagnostics.
	 *
	 * @var string
	 */
	private $_lifecyclePhase = 'initialization';

	/**
	 * A collection of broadcasted events
	 *
	 * @var array
	 */
	private $_broadcastedEvents = [];

	/**
	 * An array to store the broadcast chain
	 *
	 * @var array
	 */
	private $_broadcastChain = [];

	/**
	 * Store the last arguments
	 *
	 * @var null
	 */
	private $_last_args = null;

	/**
	 * Store the depth of this application
	 *
	 * @var int
	 */
	private $_depth = 0;

	/**
	 * Store directory to proxy files from
	 *
	 * @var string
	 */
	private $_assetDir = "";

	/**
	 * Store the web root directory
	 *
	 * @var string
	 */
	private $_webRoot = "";

	/**
	 * Default configuration for the application
	 *
	 * @var array
	 */
	protected $_defaults = array(
		'template'=>'',
		'storage'=>'',
		'name'=>'Application',
	);

	/**
	 * A collection of parameters for this application
	 *
	 * @var array
	 */
	protected $_parameters = array(
		'_method',
		'service',
		'behavior',
		'data',
	);

	/**
	 * The context for this application
	 *
	 * @var mixed
	 */
	private $_context;

	/**
	 * The connection for this application
	 *
	 * @var mixed
	 */
	private $_connection;

	/**
	 * The storage for this application
	 *
	 * @var mixed
	 */
	private $_storage;

	/**
	 * The agent for this application
	 *
	 * @var mixed
	 */
	private $_agent;

	/**
	 * A collection of services for this application
	 *
	 * @var Collection
	 */
	protected $_services;

	/**
	 * A collection of gateways for this application
	 *
	 * @var array
	 */
	protected $_gateways = [];

	/**
	 * A collection of bindings for this application
	 *
	 * @var array
	 */
	protected $_bindings = [];

	/**
	 * A collection of mappings for this application
	 *
	 * @var array
	 */
	protected $_mappings = [];

	/**
	 * A collection of mapping names for this application
	 *
	 * @var array
	 */
	protected $_mappingNames = [];
	
	/**
     * An array to store bound arguments.
     * @var array $_boundArguments 
     */
    protected $_boundArguments = [];

    /**
     * An array to store routes.
     * @var array $_routes 
     */
    protected $_routes = [];
    
    /**
     * An array to store arguments.
     * @var array $_arguments 
     */
    protected $_arguments = [];

    private $_operation = null;

    private $_conditions = [];

    private $_cmdpath = "";

    /**
     * CLI option definitions for argument parsing.
     *
     * @var array
     */
    private $_cliOptions = [];

    /**
     * Optional CLI argument parser override.
     *
     * @var Args|null
     */
    private $_cliParser = null;

    /**
     * Store the active request instance.
     *
     * @var Request|null
     */
    private $_request = null;

    /**
     * Halt outcome from the active gateway chain.
     *
     * @var GatewayOutcome|null
     */
    private $_gatewayOutcome = null;

    /** Active request trace spanning process() and run(). */
    private ?Record $_requestTrace = null;

    /**
     * The class constructor
     *
     * @return void
     */
    public function __construct($config = [])
    {
        $calledClass = get_called_class();
        $name = Arr::hasKey($config, 'name') ? $config['name'] : $calledClass;

        parent::__construct();
        $this->initializeProgrammable();
        $this->observeTraceBehaviors();
        $this->config($config);
        $this->_services = new Collection();
        $this->_broadcastedEvents[$name] = [];
		$this->_lifecyclePhase = 'ready';

        self::$_instances[$calledClass][$name] = $this;
    }

    /**
     * Get an instance of the current class.
     *
     * @return object An instance of the current class.
     */
    static function getInstance($name = null)
    {
		$calledClass = get_called_class();
		$appName = $name ?? $calledClass;
		$classInstances = Arr::hasKey(self::$_instances, $calledClass)
			? self::$_instances[$calledClass]
			: [];

		if (!Arr::hasKey($classInstances, $appName)) {
            $config = [];
            if ($name) {
                $config['name'] = $name;
            }
			new static($config);
        }

		return self::$_instances[$calledClass][$appName];
    }

    /**
     * Get the default instance of the called application class.
     *
     * @param string|null $name Optional named instance owned by the called class.
     * @return object The selected instance of the called class.
     */
    static function instance($name = null)
    {
		return static::getInstance($name);
	}

	/**
	 * Get or set the current lifecycle phase.
	 *
	 * Hosts may set a phase before resolving dependencies so failures identify
	 * the active registration, argument, boot, processing, or runtime step.
	 *
	 * @param string|null $phase
	 * @return string|self
	 */
	public function lifecyclePhase(?string $phase = null): string|self
	{
		if (func_num_args() > 0 && Str::isNotEmpty($phase)) {
			$this->_lifecyclePhase = Str::make($phase)->trim()->val();

			return $this;
		}

		return $this->_lifecyclePhase;
	}

    /**
     * Set the parameters for this request.
     *
     * @param array $params An array of parameters to set.
     *
     * @return object The current instance of the class.
     */
    public function params($params) 
    {
        $this->_parameters = Arr::toArray($params);
	
        return $this;
    }

    /**
     * Get the arguments for this request.
     *
     * @return object The current instance of the class.
     */
	public function args() {
		$this->_lifecyclePhase = 'arguments';
		global $argv;

		$parameters = Arr::make($this->_parameters);
		$argvItems = Arr::make($argv ?? []);

		if ( $argvItems->count() > 1 ) {
			$this->_arguments[$parameters[0]] = 'console';
			$parser = $this->cliParser();
			$definitions = Arr::make($this->buildCliDefinitions($argvItems->val()));
			if ($definitions->isNotEmpty()) {
				$parser->addOptions($definitions->val());
			}

			$parser->parse($argvItems->val());
			$positionals = Arr::make($parser->positionals());
			$options = Arr::make($parser->options());

			$this->_arguments[$parameters[1]] = $positionals[0] ?? $this->name();
			$this->_arguments[$parameters[2]] = $positionals[1] ?? '';
			$this->_arguments[$parameters[3]] = $positionals->slice(2)->val();
			$this->_arguments['query'] = $options->val();

			if ($options->isNotEmpty()) {
				$_GET = Arr::make($_GET ?? [])->merge($options)->val();
				$_REQUEST = Arr::make($_REQUEST ?? [])->merge($options)->val();
			}
		} elseif ( Arr::isNotEmpty($_GET ?? []) || Arr::isNotEmpty($_POST ?? []) ) {
			$args = $parameters->val();
			foreach ( $args as $arg ) {
				$this->_arguments[$arg] = Util::value($arg);
			}
		}

		$uri = new Uri();
		$uriParts = Arr::make($uri->parts);

		// Get the method for this request
		$this->_arguments[$parameters[0]] = $this->argumentOr($parameters[0], Str::make($_SERVER['REQUEST_METHOD'] ?? 'GET')->lower()->val());

		// Get the service targeted by this request
		$this->_arguments[$parameters[1]] = $this->argumentOr($parameters[1], $uriParts[0] ?? $this->name());

		// get the behavior triggered by this request
		$this->_arguments[$parameters[2]] = $this->argumentOr($parameters[2], $uriParts[1] ?? $this->defaultBehavior());

		// get the data triggered by this request
		$this->_arguments[$parameters[3]] = $this->argumentOr($parameters[3], $uriParts->slice(2)->val());

		return $this;
	}

	private function argumentOr(string $key, mixed $default): mixed
	{
		$arguments = Arr::make($this->_arguments);

		if ($arguments->hasKey($key) && Val::isNotNull($arguments[$key])) {
			return $arguments[$key];
		}

		return $default;
	}

	public function assetDir($directory = null) {
		if ( $directory ) {
			$this->_assetDir = $this->assetRootPath($directory);
		}
		return $this->_assetDir;
	}

	public function webRoot($path = null) {
		if ( $path ) {
			$this->_webRoot = $this->assetRootPath($path);
		}
		return $this->_webRoot;
	}

	public function fileExists($path) {
		foreach ($this->assetCandidates($path) as $candidate) {
			if (FileSystem::fileExists($candidate)) {
				return true;
			}
		}

		return false;
	}

	public function fileContents($path) {
		if (Str::isEmpty($path)) {
			return null;
		}

		foreach ($this->assetCandidates($path) as $candidate) {
			if (!FileSystem::fileExists($candidate)) {
				continue;
			}

			header(HTTP::headerLine('Content-type', $this->getMimeType($candidate)));

			return (new FileSystem($candidate))->read()->contents();
		}

		return null;
	}

	private function assetCandidates($path): Arr
	{
		return Arr::make([$this->webRoot(), $this->assetDir()])
			->map(fn ($root) => $this->assetPath($root, $path))
			->filter(fn ($candidate) => Str::make($candidate)->isNotEmpty());
	}

	private function assetPath($root, $path): string
	{
		$root = $this->assetRootPath($root);
		$path = Str::make((string)$path)->trim('/\\')->val();

		return Arr::make([$root, $path])
			->filter(fn ($part) => Str::make($part)->isNotEmpty())
			->join(DIRECTORY_SEPARATOR)
			->val();
	}

	private function assetRootPath($path): string
	{
		$path = Str::make((string)$path)->trim()->val();

		if ($path === DIRECTORY_SEPARATOR) {
			return $path;
		}

		return rtrim($path, '/\\');
	}

	public function getMimeType($filename) {
	    $realpath = realpath($filename);
	    
	    $extension = pathinfo($filename, PATHINFO_EXTENSION);

	    $mimetype = 'application/octet-stream';

	    switch (strtolower($extension)) {
	        case 'css':
	            $mimetype = 'text/css';
	            break;
	        case 'js':
	            $mimetype = 'application/javascript';
	            break;
	        case 'html':
	            $mimetype = 'text/html';
	            break;
	        case 'gif':
	            $mimetype = 'image/gif';
	            break;
	        case 'png':
	            $mimetype = 'image/png';
	            break;
	        case 'jpg':
	        case 'jpeg':
	            $mimetype = 'image/jpeg';
	            break;
	        // Add more common web formats here as needed
	        default:
				if ($realpath && function_exists('mime_content_type')) {
			        $mimeType = mime_content_type($realpath);
			        if (!empty($mimeType)) {
			            $mimetype = $mimeType;
			            break;
			        }
			    }
	            $mimetype = 'application/octet-stream'; // Return a generic MIME type if not matched
	            break;
	    }

	    Dev::do('_post', [$filename, $mimetype]);

	    return $mimetype;
	}

	public function process()
    {
        if ($this->_requestTrace instanceof Record) {
            $this->completeTrace($this->_requestTrace, ['outcome' => 'superseded'], ['outcome' => 'superseded']);
        }
        $args = $this->requestArguments();
        $this->_requestTrace = $this->beginTrace('application.request', [
            'method' => $this->_arguments['_method'] ?? null,
            'service' => $args['service'] ?? null,
            'behavior' => $args['behavior'] ?? null,
            'path' => parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH),
        ], ['phase' => 'processing', 'application' => $this->name()]);

        try {
            return $this->prepareRequest();
        } catch (\Throwable $exception) {
            $this->completeTrace($this->_requestTrace, null, ['phase' => 'processing'], $exception);
            $this->_requestTrace = null;
            throw $exception;
        }
    }

    protected function prepareRequest() {
		$this->_gatewayOutcome = null;
		$this->_operation = null;
		$this->_conditions = [];
		$this->_lifecyclePhase = 'processing';
		$args = $this->requestArguments();

		$behavior = $args['behavior'];
		
		$uri = new Uri();
		$methodMappings = $this->methodMappings();
		if ( $methodMappings->isNotEmpty() && $this->uriExists($methodMappings->keys()->val()) ) {

			// $mapping = $this->_mappings[$this->_arguments['_method']][$location];
			$this->_cmdpath = $this->returnMatchingUri($methodMappings->keys()->val());
			$mapping = $methodMappings[$this->_cmdpath];

			$request = new Request();
			$this->_request = $request;

			foreach ($mapping->gateways() as $gatewayName) {
				if ( isset( $this->_gateways[$gatewayName] ) ) {
					$gatewayClass = $this->_gateways[$gatewayName];
					$gateway = $this->resolve($gatewayClass);
					try {
						$outcome = $gateway->process($request, $this->_arguments);
					} catch (GatewayHaltException $exception) {
						$outcome = $exception->outcome();
					}

					if ($outcome instanceof GatewayOutcome && $outcome->halted()) {
						$this->_gatewayOutcome = $outcome;
						break;
					}
				}
			}

			if ($this->_gatewayOutcome) {
				return $this;
			}

			$this->_operation = $this->prepareCallable($mapping->callable);
			$this->_conditions = Arr::make($args['data'])->merge($uri->buildArguments($this->_cmdpath))->val();
		}

		return $this;
	}

	/**
	 * Main method that starts the application
	 *
	 * @return $this
	 */
	public function run()
    {
        $trace = $this->_requestTrace ?? $this->beginTrace('application.run', [
            'method' => $this->_arguments['_method'] ?? null,
            'service' => $this->_arguments['service'] ?? null,
            'behavior' => $this->_arguments['behavior'] ?? null,
        ], ['phase' => 'runtime', 'application' => $this->name()]);

        try {
            $result = $this->runRequest();
            $this->completeTrace($trace, [
                'gateway_halted' => (bool)$this->_gatewayOutcome,
                'result_type' => get_debug_type($result),
            ], ['phase' => 'completed', 'gateway_halted' => (bool)$this->_gatewayOutcome]);
            $this->_requestTrace = null;
            return $result;
        } catch (\Throwable $exception) {
            $this->completeTrace($trace, null, ['phase' => 'runtime'], $exception);
            $this->_requestTrace = null;
            throw $exception;
        }
    }

    protected function runRequest() {
		if ($this->_gatewayOutcome && $this->_gatewayOutcome->halted()) {
			return $this;
		}

		$this->_lifecyclePhase = 'runtime';
		$args = $this->requestArguments();
		$behavior = $args['behavior'];
		$uri = new Uri();

		$methodMappings = $this->methodMappings();
		if ( $methodMappings->isNotEmpty() && $this->uriExists($methodMappings->keys()->val()) ) {
			$this->attachOperationParent($this->_operation);

			$result = $this->executeServiceMethod($this->_operation, $this->_conditions);

			$this->boost(new Event('OnAppNavigated'), $this->getMappingName($this->_cmdpath, $this->_arguments['_method']) ?? $this->_cmdpath);

			print($result);
		} elseif ( $args['service'] == $this->name() ) {
			$data = Arr::hasKey($args, 'data') ? $args['data'] : null;
			
			$this->boost($behavior, $data);
		} elseif ($this->fileExists($uri->path) && $uri->path != "") {
			print( $this->fileContents($uri->path) );
		} else {
			if (Str::is($behavior)) {
				$behavior = new Behavior($behavior);
			}

			$behavior->context = $args;
			$behavior->target = $this;

			try {
				$behavior->target = $this->service($args['service']);
			} catch( Exception $e ) {
				// Keep the application as the fallback target when no service is registered.
			}
			$args['behavior'] = $behavior;

			call_user_func_array([$this, 'message'], Arr::make($args)->values()->val());
		}

		return $this;
	}

	/**
	 * Return the outcome from the most recent gateway chain.
	 *
	 * @return GatewayOutcome|null
	 */
	public function gatewayOutcome(): ?GatewayOutcome
	{
		return $this->_gatewayOutcome;
	}

	private function defaultBehavior(): string
	{
		return '';
	}

	    private function attachOperationParent(mixed $operation): void
    {
        $target = is_array($operation) ? ($operation[0] ?? null) : $operation;
        if (is_object($target) && method_exists($target, 'traceExport')) {
            $this->traceChild($target);
        }
        if ($target instanceof Service) {
            $target->parent($this);
        }
    }

	/**
	 * Return request arguments without the transport method entry.
	 *
	 * @return array
	 */
	private function requestArguments(): array
	{
		return Arr::make($this->_arguments)->slice(1)->val();
	}

	/**
	 * Return mappings for the active request method.
	 *
	 * @return Arr
	 */
	private function methodMappings(): Arr
	{
		$method = $this->_arguments['_method'] ?? null;

		return Arr::make($this->_mappings[$method] ?? []);
	}

	/**
	 * The `boost` method broadcasts a behavior object to the target object.
	 * 
	 * @param mixed $behavior A string or an object that represents a behavior.
	 * @param mixed $args A context for the behavior.
	 * @return void
	 */
	public function boost( $behavior, $args = null ) {
		if (Str::is($behavior)) {
			$behavior = new Behavior($behavior);
		}

		$behavior->context = $args ?? $behavior->context;
		$behavior->target = $behavior->target ?? $this;

		call_user_func_array([$this, 'broadcast'], [$behavior]);
	}

	/**
	 * The `serve` method delegates a behavior to a service.
	 * 
	 * @param string $service The name of the service.
	 * @param mixed $behavior The behavior to be performed.
	 * @param mixed $args The arguments for the behavior.
	 * @return void
	 */
	public function serve( $service, $behavior, $args ) {
		$this->service($service)->perform($behavior, $args);
	}

	/**
	 * The `execute` method executes a behavior.
	 * 
	 * @param mixed $behavior A string or an object that represents a behavior.
	 * @param mixed $args A context for the behavior.
	 * @return $this The instance of the object.
	 */
	public function execute( $behavior, $args = null, $callback = null )
	{
		$this->_last_args = null;
		if ( Str::is($behavior) )
			$behavior = new Behavior( $behavior );

		if ( $behavior instanceof Behavior ) {
			$this->_broadcastedEvents[$this->name()] = array($behavior->name());

			$behavior->context = $args;	
		
			$this->perform($behavior);
		}

		if ( $callback ) {
			call_user_func_array($callback, [$args]);
		}

		return $this;
	}

	/**
	 * Execute a behavior on a service as a command
	 * @param  string $service  The name of the service
	 * @param  Behavior|string $behavior The behavior to be executed
	 * @param  mixed $data     The data to be passed to the behavior
	 * @param  callable $callback The callback function to be executed
	 * @return mixed           The result
	 */
	public function command( $service, $behavior, $data = null, $callback = null )
	{
		$result = null;
		$module = $this->_services[$service];
		
		// $module = instance($service);

		if ( $module ) {
			$module->message($behavior, $data);
			$module = $this->service($service);

			if (method_exists($module, 'response')) {
				$result = $module->response();
			} else if (method_exists($module, 'status')) {
				$result = $module->status();
			}

			if ( $callback ) {
				return $callback($result);
			}
		} else {
			return $callback("Resource not found");
		}
		return;
	}

	/**
	 * The `bind` method creates a binding between two classes.
	 * 
	 * @param string $classname The name of the original class.
	 * @param string $newclassname The name of the new class.
	 * @return self
	 */
	public function bind( $classname, $newclassname ): self
	{
		$this->_lifecyclePhase = 'registration';
		$this->_bindings[$classname] = $newclassname;

		return $this;
	}

	/**
	 * The `bindArgs` method creates a mapping of arguments for a class.
	 * 
	 * @param array $arguments The array of arguments.
	 * @param string $classname The name of the class to be mapped. Default is '_'.
	 * @return self
	 */
	public function bindArgs( array $arguments, string $classname = '_' ): self
	{
		$this->_lifecyclePhase = 'arguments';
		$this->_boundArguments[$classname] = $arguments;

		return $this;
	}

	/**
	 * Get the current request instance.
	 *
	 * @return Request|null
	 */
	public function request(): ?Request
	{
		return $this->_request;
	}

	/**
	 * Register CLI option definitions.
	 *
	 * @param array $definitions
	 * @return self
	 */
	public function cliOptions(array $definitions): self
	{
		$this->_cliOptions = $definitions;
		return $this;
	}

	/**
	 * Provide a custom CLI argument parser.
	 *
	 * @param Args $parser
	 * @return self
	 */
	public function cliParser(Args $parser = null): Args
	{
		if ($parser instanceof Args) {
			$this->_cliParser = $parser;
		}

		return $this->_cliParser ?? new Args([
			'allowUnknown' => true,
			'autoHelp' => false,
		]);
	}

	/**
	 * The `name` method returns the name of the object or sets a new name for the object.
	 * 
	 * @param string|null $newname The new name for the object.
	 * @return mixed The name of the object.
	 */
	public function name( $newname = null )
	{
		return $this->config('name', $newname);
	}
	
	/**
	 * Adds a new route to the application's mappings.
	 *
	 * @param string $method The HTTP method for the route.
	 * @param string $path The path of the route.
	 * @param callable $callable The callback function to be executed when the route is matched.
	 * @param string $name An optional name for the route.
	 *
	 * @return Mapping The newly created mapping object.
	 */
	public function map($method, $path, $callable, $name = '')
	{
		$mapping = new Mapping();
		$mapping->method = $method;
		$mapping->path = $path;
		$mapping->callable = $callable;
		$mapping->name = $name;
		
		$this->_mappings[$method][$path] = $mapping;

		return $mapping;
	}

	/**
	 * Returns the mappings for the aplication
	 * 
	 * @return array The mappings for the application
	 */
	public function maps()
	{
		return $this->_mappings;
	}

	/**
	 * Gets the name of a mapping for a given location and HTTP method.
	 *
	 * @param string $location The location to search for.
	 * @param string $method The HTTP method to search for.
	 *
	 * @return string The name of the mapping, or an empty string if no matching mapping was found.
	 */
	public function getMappingName( $location, $method = 'get' ) {
		$result = '';
		foreach ( $this->_mappings[$method] as $path=>$mapping ) {
			if ( $location == $path || $location.'/' == $path ) {
				$result = $mapping->name;
				break; 
			}
		}
		return $result;
	}

	/**
	 * Adds a new gateway class to the application's gateways.
	 *
	 * @param string $name The name of the gateway.
	 * @param string $class The name of the class that implements the gateway.
	 *
	 * @return Application The current application instance.
	 */
	public function gateway($name, $class)
	{
		$this->_gateways[$name] = $class;

		return $this;
	}

	/**
	 * Creates a property of the application that is a programmable object.
	 *
	 * @param string $name The name of the property to create.
	 * @param mixed $data Optional data to assign to the property.
	 * @param mixed $configuration Optional configuration for the programmable object.
	 *
	 * @return Programmable The newly created programmable object.
	 */
	public function component( $name, $data = null, $configuration = null )
	{	
		$object = null;
		if ( Val::isNull($this->$name)) {
			// Create anonymous class
			$object = new class extends Obj {
				use Programmable;
			};
			$object->initializeProgrammable();
			$object->config( $configuration );
			if (Val::isNotNull($data)) {
				$object->assign( $data );
			}
		}

		$this->field( $name, $object );

		return $object;
	}

	/**
	 * Creates a delegate service for the application and registers it
	 *
	 * @param string $name         The name of the service
	 * @param mixed  $reference    The reference to the instance of the service or the class name
	 * @param array  $args         The arguments passed to the service
	 *
	 * @return self
	 */
	public function delegate( $name, $reference = null, $args = null )
	{
		$params = func_get_args();
		$args = $args ?? Arr::make($params)->slice(2)->val();

		$service = new Service();
		$service->parent($this);
		if ( is_object($reference) ) {
			$service->instance = $reference;
			$service->type = get_class($reference);
			$service->scope = $reference;
			if ($reference instanceof Service) {
				$reference->parent($service);
			}
		} elseif ( Val::isNotNull($reference) ) {
			$service->type = $reference;	
			$service->scope = $this;
			if ( is_subclass_of($reference, Service::class) && Arr::size($args) == 0 ) {
				$service->instance = $this->resolve($reference);
			}
		} else {
			$component = $this->component( $name );
			$component->_parent = $this;
			$service->instance = $component;
			$service->type = get_class($component);
			$service->scope = $component;
		}

		$service->name = $name;
		$service->arguments = $args;

		$this->_services->add( $service, $name );

		return $this;
	}

	/**
	 * Registers a behavior and a function under a given service, automatically routes it
	 *
	 * @param string $serviceName  The name of the service
	 * @param mixed  $behavior     The behavior to be registered
	 * @param mixed  $callable     The callable function to be registered
	 * @param int    $level        The level of the service
	 * @param int    $priority     The priority of the behavior
	 *
	 * @return self
	 */
	public function register( $serviceName, $behavior, $callable, $level = Service::LOCAL_LEVEL, $priority = 0 )
	{
		if (Str::is($behavior))
			$behavior = new Behavior($behavior, $priority);

		if ( $serviceName == $this->name() ) {
			$function_name = uniqid($behavior->name().'_');
			$this->learn($function_name, $callable, $behavior);
		} else {
			if ( !$this->_services->has( $serviceName ) ) {
				$this->delegate($serviceName);
			}

			$handler = new Handler($behavior, $callable);

			$this->_services[$serviceName]->register($behavior->name(), $handler, $level);
		}

		$this->route($this->name(), $serviceName, $behavior);

		return $this;
	}

	/**
	 * Configures the given behaviors to be routed to the given sub-services
	 *
	 * @param string $senderName The name of the sender service
	 * @param string $recipientName The name of the recipient service
	 * @param mixed $behavior The behavior to be routed
	 * @param callable $callback The callback function for the behavior
	 *
	 * @return $this The instance of the class
	 */
	public function route( $senderName, $recipientName, $behavior, $callback = null )
	{
		if ( !$this->_services->has( $senderName ) && $this->name() != $senderName ) {
			throw new Exception("The service {$senderName} is not registered", 1);
		}

		if ( !$this->_services->has( $recipientName ) && $this->name() != $recipientName )
		{
			throw new Exception("The service {$recipientName} is not registered", 1);
		}

		if (Str::is($behavior)) {
			$behavior = new Behavior($behavior);
		}

		$handlers = $this->_handlers->get($behavior->name());
		$new_broadcast = true;
		$broadcaster = [$this, 'broadcast'];

		foreach ($handlers as $handler) {
			if ($handler->callback() == $broadcaster && $handler->name() == $behavior->name()) {
				$new_broadcast = false;
				break;
			}
		}

		if ( $this->name() == $senderName && $new_broadcast ) {
			$this->behavior($behavior, $broadcaster);
		} elseif ($callback) {
			$this->register($senderName, $behavior, [$this, 'boost']);
		}

		$this->_routes[$behavior->name()][$senderName][] = ['recipient'=>$recipientName, 'callback'=>$callback];

		return $this;
	}

	/**
	 * Retrieves the service specified by the service name
	 *
	 * @param string $serviceName The name of the service
	 * @param string $call The function name to call on the service
	 *
	 * @return mixed The instance of the service or the response of the called function on the service
	 */
	public function service( $serviceName, $call = null )
	{
		if ( !$this->_services->has( $serviceName ) )
			throw new Exception("The service {$serviceName} is not registered", 1);
		
		try {
			$serviceDefinition = $this->_services[$serviceName];
        $this->traceChild($serviceDefinition);
        if (method_exists($serviceDefinition, 'parent')) $serviceDefinition->parent($this);
        $service = $serviceDefinition->instance();
		} catch( \Exception $e ) {
			error_log($e->getMessage());
			$service = $this->resolve($serviceName);
		}
		if ( $call )
		{
			$params = func_get_args();
			$args = Arr::make($params)->slice(2)->val();

			$response = $this->_services[$serviceName]->call( $call, $args );

			$this->_services[$serviceName]->dispatch( Event::COMPLETE, $response);
		}

		return $service;
	}

	/**
	 * Broadcasts the behavior to all the recipients
	 *
	 * @param Behavior $behavior The behavior to broadcast
	 * @param mixed $args The arguments for the broadcast
	 */
	public function broadcast( $behavior, $args = null )
	{
		if (Arr::isEmpty($this->_broadcastChain)) $this->_broadcastChain = ["Base"];

		if ( !($behavior instanceof Behavior) )
		{
			throw new Exception("Invalid Behavior");
		}

		$behavior->context = $args ?? $behavior->context;

		$this->_last_args = $behavior->context ?? $this->_last_args;
		
		$this->_depth++;
		try {
		foreach ( $this->_routes as $behaviorName=>$senders )
		{
			if ( $behavior->name() == $behaviorName )
			{
				foreach ( $senders as $senderName=>$recipients )
				{
					if (!Arr::hasKey($this->_broadcastedEvents, $senderName)) $this->_broadcastedEvents[$senderName] = [];

					if (Arr::has($this->_broadcastedEvents[$senderName], $behavior->name())) {
						continue;
					}

					foreach ( $recipients as $recipient )
					{
						$targetName = '';
						if ($behavior->target instanceof Service || $behavior->target instanceof Application) {
							$targetName = $behavior->target->name();
						} else {
							foreach ( $this->_services as $service ) {
								if ( $service->instance === $behavior->target ) {
									$targetName = $service->name();
									break;
								}
							}
						}
						if (
							!Arr::has($this->_broadcastedEvents[$senderName], $behavior->name()) && 
							$targetName == $senderName || 
							( Arr::hasKey($this->_broadcastChain, $this->_depth-1) && $this->_broadcastChain[$this->_depth-1] == $targetName)
						)
						{
							$name = $recipient['callback'] ? $recipient['callback'] : $behavior->name();

							$this->_broadcastChain[$this->_depth] = $senderName;
							
							$this->_broadcastedEvents[$senderName][] = $name;

							$this->message( $recipient['recipient'], $behavior, $this->_last_args, $recipient['callback'] );
						}
					}
				}
			}
		}

		} finally {
			$this->_depth--;

			if ( $this->_depth == 0 ) {
				$this->_broadcastedEvents = [];
				$this->_broadcastChain = [];
				$this->_last_args = null;
			}
		}
	}

	/**
	 * Return the matching URI from a route collection.
	 *
	 * @param iterable $uris
	 * @return mixed string|bool
	 */
	private function matchingUri( $uris )
	{
		$uri = new Uri();
		foreach ( Arr::make($uris) as $testUri ) {
			if ( $uri->match($testUri) ) {
				return $testUri;
			}
		}
		return false;
	}

	/**
	 * Check if the given uris exists
	 *
	 * @param array $uris
	 * @return bool
	 */
	private function uriExists( $uris )
	{
		return $this->matchingUri($uris) !== false;
	}

	/**
	 * Return the matching uri if exists
	 *
	 * @param array $uris
	 * @return mixed string|bool
	 */
	private function returnMatchingUri( $uris )
	{
		return $this->matchingUri($uris);
	}

	/**
	 * Send a message to the recipient with the specified behavior
	 *
	 * @param string $service
	 * @param object $behavior
	 * @param mixed $data
	 * @param mixed $callback
	 * @return mixed
	 */
	private function message( $service, $behavior, $data = null, $callback = null )
	{
		if ( '' === $service ) {
			$service = $this->name();
		} 

		if ( $this->name() == $service ) {
			$recipient = $this;
			$behavior->context = $data;
		} else {
			$recipient = $this->_services[$service];
		}

		if ( Val::isNotNull($callback) && Str::is($callback) ) {
			$behavior = new Behavior($callback);
		}

		if ( $recipient instanceof Application ) {
			$recipient->execute($behavior, $data, $callback);
		} elseif ( $recipient instanceof Service ) {
			$recipient->message($behavior, $data, $callback);
		} elseif ( $recipient instanceof IBehavioral ) {
			$recipient->perform($behavior, $data);
		} elseif ( $recipient instanceof IDispatcher ) {
			$recipient->dispatch($behavior, $data);
		} elseif ( is_callable([$recipient, $behavior->name()] ) ) {
			call_user_func_array([$recipient, $behavior->name()], [$data]);
		} else {
			header(HTTP::statusLine(404, 'HTTP/1.0') ?? 'HTTP/1.0 404 Not Found');
			return '404';
		}
	}

	/**
	 * Return the registered abilities
	 * @return array The abilities of the application
	 */
	public function getAbilities()
    {
        $abilities = [];

        foreach ($this->_routes as $behaviorName => $senders) {

            foreach ($senders as $senderName => $recipients) {
                foreach ( $recipients as $recipient ) {
                    $service = $recipient['recipient'];
	                if (!Arr::hasKey($abilities, $service)) {
	                    $abilities[$service] = [];
	                }

	                if (!Arr::has($abilities[$service], $behaviorName)) {
	                    $abilities[$service][] = $behaviorName;
	                }
	            }
            }
        }

        return $abilities;
    }

	/**
	 * Create an instance of a given class
	 *
	 * @param string $class
	 * @param Application|string|null $application Application instance or name owned by the called class.
	 * @return object
	 */
	static function makeInstance(string $class, Application|string|null $application = null)
	{
		$app = $application instanceof Application
			? $application
			: static::instance($application);

		return $app->getDynamicInstance($class);
	}

	/**
	 * Create an instance of a class with its dependencies
	 *
	 * @param string $class
	 * @return object
	 */
	public function getDynamicInstance(string $class )
	{
		$requestedClass = $class;
		if (Arr::hasKey($this->_bindings, $class)) {
			$class = $this->_bindings[$class];
		}

		$reflection = new \ReflectionClass($class);
		if (!$reflection->isInstantiable()) {
			throw new DependencyResolutionException(
				$requestedClass,
				$this->_lifecyclePhase,
				(string)$this->name(),
				$class
			);
		}

		$constructor = $reflection->getConstructor();

		if ( Val::isNull($constructor) ) {
			return $reflection->newInstance();
		}

		$arguments = $this->boundArguments($requestedClass);
		if ($requestedClass !== $class) {
			$arguments = Arr::make($arguments)
				->merge($this->boundArguments($class))
				->val();
		}

		$dependencies = $this->handleDependencies($constructor, $arguments);

		$values = Arr::make($dependencies)->values()->val();

		return $reflection->newInstanceArgs($values);
	}

	/**
	 * Get instance or registered item
	 * 
	 * @param string $class 
	 * @return mixed
	 */
	public function resolve(string $class )
	{
		return $this->getDynamicInstance($class);
	}

	/**
	 * Execute service method
	 * 
	 * @param callable $callable 
	 * @param array $arguments 
	 * @return mixed
	 */
	private function executeServiceMethod( $callable, Array $arguments = [] )
	{
		$functionOrMethod = null;

		if ( \is_array($callable) ) {
			$functionOrMethod = new \ReflectionMethod($callable[0], $callable[1]);
		} elseif ( \is_string($callable) ) {
			$functionOrMethod = new \ReflectionFunction($callable);
		} elseif ( \is_callable($callable) ) {
			$functionOrMethod = new \ReflectionFunction($callable);
		}

		if ( $functionOrMethod === null ) {
			return null;
		}

		$target = is_array($callable) && is_object($callable[0] ?? null) ? $callable[0] : null;
        $serviceTrace = $target && method_exists($target, 'beginTrace')
            ? $target->beginTrace('service.method', [
                'method' => is_array($callable) ? (string)$callable[1] : get_debug_type($callable),
            ])
            : null;

        try {
            $dependencies = $this->handleDependencies($functionOrMethod, $arguments);

            if (is_string($callable)) {
                $result = $functionOrMethod->invokeArgs($dependencies);
            } elseif (is_array($callable)) {
                $object = is_string($callable[0]) ? null : $callable[0];
                $result = $functionOrMethod->invokeArgs($object, $dependencies);
            } elseif (is_callable($callable)) {
                $result = $functionOrMethod->invokeArgs($dependencies);
            }

            if ($serviceTrace instanceof Record) {
                $target->completeTrace($serviceTrace, ['response_type' => get_debug_type($result)]);
            }
            return $result;
        } catch (\Throwable $exception) {
            if ($serviceTrace instanceof Record) {
                $target->completeTrace($serviceTrace, null, [], $exception);
            }
            throw $exception;
        }
	}

	/**
	 * Get bound arguments
	 * 
	 * @param string $classname 
	 * @return array
	 */
	private function boundArguments(String $classname = null)
	{
		$boundArguments = Arr::make($this->_boundArguments);

		if ( $boundArguments->hasKey($classname) ) {
			return $this->_boundArguments[$classname];
		}

		if ( $classname ) {
			$class = new \ReflectionClass($classname);
	        $parents = [];
	        $interfaces = [];
	       
	        while ($parent = $class->getParentClass()) {
	            $parents[] = $parent->getName();
	            $interfaces = Arr::make($parent->getInterfaceNames())->merge($interfaces)->val();
	            $class = $parent;
	        }

	        foreach ( $parents as $parent ) {
                if ( $boundArguments->hasKey($parent) ) {
					return $this->_boundArguments[$parent];
				}
	        }
	        foreach ( $interfaces as $interface ) {
                if ( $boundArguments->hasKey($interface) ) {
					return $this->_boundArguments[$interface];
				}
	        }
	    }

	    return $this->_boundArguments['_'] ?? [];
	}

	/**
	 * Handle the dependencies of the function or method passed as the first parameter
	 *
	 * @param ReflectionFunctionAbstract $functionOrMethod The function or method to handle its dependencies
	 * @param array $arguments The arguments to pass to the function or method
	 *
	 * @return array The dependencies of the function or method
	 */
	private function handleDependencies ( $functionOrMethod, $arguments = [] )
	{
		$parameters = $functionOrMethod->getParameters();
		$dependencies = [];
		
		$varTypes = Arr::make(['string', 'int', 'float', 'bool', 'array', 'object', 'callable', 'iterable', 'void', 'null']);

		$callingClass = null;
		if ( $functionOrMethod instanceof \ReflectionMethod ) {
			$callingClass = $functionOrMethod?->class;
		}
		
		foreach ($parameters as $parameter) {

			// Get the name of the dependency class
			$dependencyClass = '';
			$dependencyClassObj = $parameter->getType();
			if ( $dependencyClassObj ) {
				$dependencyClass = $dependencyClassObj->getName();
			}
			$dependencyName = $parameter->getName();

			// Merge the arguments with the application registered named bindings by class
			$arguments = Arr::make($this->boundArguments($callingClass))->merge($arguments)->val();

			if ($dependencyClass === Request::class && $this->_request) {
				$dependencies[$dependencyName] = $this->_request;
				continue;
			}

			// Check if the argument exists for the current dependency
			if ( Arr::hasKey($arguments, $dependencyName) ) {
				$dependencies[$dependencyName] = $arguments[$dependencyName];
				if ( !$varTypes->has($dependencyClass) ) {
					continue;
				}
			}

			// If the dependency class exists, get its dependencies and create an instance of it
			if ( $varTypes->has($dependencyClass) ) {
				$dependencies[$dependencyName] = $arguments[$dependencyName] ?? ( $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null );
			} elseif ( $dependencyClass ) {
				$dependencies[$dependencyName] = $parameter->isDefaultValueAvailable()
					? $parameter->getDefaultValue()
					: $this->getDynamicInstance($dependencyClass);
			}
		}

		return $dependencies;
	}

	/**
	 * Prepare the callable passed as the parameter
	 *
	 * @param callable $callable The callable to prepare
	 *
	 * @return callable The prepared callable
	 */
	private function prepareCallable( $callable )
	{
		if ( \is_string($callable) ) {

			return $callable;
		}

		if ( \is_array($callable) ) {

			$objectOrClassName = $callable[0];
			$methodName = $callable[1];

			$method = new \ReflectionMethod($objectOrClassName, $methodName);

			if ( \is_string($objectOrClassName) && !$method->isStatic() ) {
				$objectOrClassName = $this->resolve($objectOrClassName);
			}

			$preparedCallable = [$objectOrClassName, $methodName];

			return $preparedCallable; 
		}

		if ( \is_callable($callable) ) {
			return $callable;
		}
	}

	/**
	 * Build CLI option definitions from registered options and argv inspection.
	 *
	 * @param array $argv
	 * @return array
	 */
	private function buildCliDefinitions(array $argv): array
	{
		$definitions = Arr::make();

		foreach ($this->_cliOptions as $definition) {
			if ($definition instanceof OptionDefinition) {
				$definitions[$definition->name()] = $definition;
			}
		}

		$argvItems = Arr::make($argv);
		$count = Num::make($argvItems->count());
		$index = Num::make(1);

		while ($index->val() < $count->val()) {
			$arg = $argvItems[$index->val()];
			if (!Str::is($arg) || Str::pos($arg, '--') !== 0) {
				$index->increment();
				continue;
			}

			$name = Str::make(Str::sub($arg, 2));
			if ($name->isEmpty()) {
				$index->increment();
				continue;
			}

			$value = null;
			$eqPos = $name->pos('=');
			if ($eqPos !== false) {
				$value = $name->sub($eqPos + 1);
				$name = Str::make($name->sub(0, $eqPos));
			}

			if ($name->isEmpty()) {
				$index->increment();
				continue;
			}

			$type = 'string';
			if ($name->pos('no-') === 0) {
				$name = Str::make($name->sub(3));
				$type = 'bool';
			} elseif (Val::isNull($value)) {
				$next = $argvItems[$index->val() + 1] ?? null;
				$type = ($next !== null && Str::pos((string)$next, '-') !== 0) ? 'string' : 'bool';
			}

			if ($name->isEmpty()) {
				$index->increment();
				continue;
			}

			if (!$definitions->hasKey($name->val())) {
				$definitions[$name->val()] = new OptionDefinition($name->val(), [
					'type' => $type,
				]);
			}

			$index->increment();
		}

		return $definitions->values()->val();
	}
}
